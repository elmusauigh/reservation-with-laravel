<?php

namespace App\Http\Controllers;

use App\Http\Requests\SalleRequest;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\User;
use App\Notifications\SalleDesactivee;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SalleController extends Controller
{
    public function enregistrer(SalleRequest $request, ?Salle $salle = null)
    {
        $data = $request->validated();

        try {
            return DB::transaction(function () use ($request, $data, $salle) {
                $piece = $salle ? Salle::lockForUpdate()->findOrFail($salle->id) : new Salle();
                $futures = $this->preparerDesactivation($request, $piece, $data);
                if ($futures instanceof Response) {
                    return $futures;
                }
                $ancien = $piece->nom;
                $piece->fill([
                    'nom' => $data['nom'], 'capacite' => $data['capacite'], 'active' => $data['active'],
                    'equipements' => implode(' · ', $data['equipment'] ?? []),
                    'tarif_15min' => $data['tarif_15min'] ?? null,
                    'description' => $data['description'] ?? '',
                ])->save();

                if ($ancien !== null && $ancien !== $piece->nom) {
                    Reservation::where('salle', $ancien)->update(['salle' => $piece->nom]);
                }
                $piece->facturerConfirmations();
                $message = $salle ? 'Salle mise à jour.' : 'Salle ajoutée.';
                return redirect(route('owner').'#salles')->with('salle_message',
                    $message.$this->notifierClients($piece, $futures));
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nom' => 'Ce nom de salle est déjà utilisé.']);
        }
    }

    public function disponibilite(Request $request, Salle $salle)
    {
        $data = $request->validate(['active' => 'required|boolean']);
        return DB::transaction(function () use ($request, $salle, $data) {
            $piece = Salle::lockForUpdate()->findOrFail($salle->id);
            $futures = $this->preparerDesactivation($request, $piece, $data);
            if ($futures instanceof Response) {
                return $futures;
            }
            $piece->update($data);

            return redirect(route('owner').'#salles')->with('salle_message',
                'Disponibilité mise à jour.'.$this->notifierClients($piece, $futures));
        }, 3);
    }

    // L'alerte est enregistrée dans la même transaction que la désactivation.
    private function notifierClients(Salle $salle, Collection $futures): string
    {
        if ($futures->isEmpty()) {
            return '';
        }

        $groupes = $futures->groupBy('user_id');
        $clients = User::whereKey($groupes->keys()->all())->get(['id']);
        foreach ($clients as $client) {
            $client->notify(new SalleDesactivee($salle->nom, $groupes->get($client->id)));
        }

        $nombre = $clients->count();
        $message = $nombre === 1 ? ' 1 client notifié.' : " {$nombre} clients notifiés.";
        if ($nombre < $groupes->count()) {
            $message .= ' Certaines réservations ne sont liées à aucun compte accessible.';
        }
        return $message;
    }

    // Retourne soit l'avertissement à afficher, soit les réservations à notifier.
    private function preparerDesactivation(Request $request, Salle $salle, array $data): Response|Collection
    {
        if (!$salle->active || $data['active']) {
            return collect();
        }

        $maintenant = now();
        $futures = $salle->reservations()->whereIn('statut', Reservation::OCCUPE)
            ->where(function ($jours) use ($maintenant) {
                $jours->where('date_reservation', '>', $maintenant->toDateString())
                    ->orWhere(function ($jour) use ($maintenant) {
                        $jour->where('date_reservation', $maintenant->toDateString())
                            ->where('heure_debut', '>', $maintenant->toTimeString());
                    });
            })
            ->orderBy('date_reservation')->orderBy('heure_debut')->orderBy('id')
            ->lockForUpdate()->get(['id', 'user_id', 'statut', 'date_reservation', 'heure_debut', 'heure_fin']);

        $cle = 'desactivation.'.$salle->id;
        $precedent = $request->session()->pull($cle);
        if ($futures->isEmpty()) {
            return $futures;
        }

        // La confirmation ne vaut que pour cette salle et le planning présenté.
        $edition = $request->routeIs('salles.update');
        $empreinte = hash('sha256', json_encode([$salle->nom, $edition, $futures], JSON_THROW_ON_ERROR));
        if ($precedent && $precedent['empreinte'] === $empreinte
            && $request->input('confirmation') === $precedent['confirmation']) {
            return $futures;
        }

        $confirmation = Str::random(40);
        $request->session()->put($cle, compact('empreinte', 'confirmation'));
        $confirmees = $futures->where('statut', 'Confirmée')->count();
        $attente = $futures->count() - $confirmees;
        $prochaine = $futures->first();
        $actualise = $request->filled('confirmation');
        return response()->view('admin.desactivation', compact(
            'salle', 'data', 'edition', 'confirmation', 'confirmees', 'attente', 'prochaine', 'actualise'
        ))->header('Cache-Control', 'private, no-store');
    }
}
