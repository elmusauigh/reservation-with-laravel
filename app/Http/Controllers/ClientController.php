<?php

namespace App\Http\Controllers;

use App\Models\Justificatif;
use App\Models\Salle;
use App\Models\User;
use App\Notifications\SalleDesactivee;
use App\Services\Disponibilites;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request, Disponibilites $agenda)
    {
        $client = $request->user();
        $maintenant = now()->toImmutable();
        $dateMin = $maintenant->toDateString();
        $jour = $request->query('jour');
        if (!is_string($jour) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $jour)
            || !checkdate((int) substr($jour, 5, 2), (int) substr($jour, 8), (int) substr($jour, 0, 4))
            || $jour < $dateMin) {
            $jour = $dateMin;
        }

        $places = max(1, (int) filter_var($request->query('places'), FILTER_VALIDATE_INT));
        $outil = in_array($request->query('outil'), Salle::EQUIPEMENTS, true) ? $request->query('outil') : '';
        $catalogue = Salle::where('active', true)->withExists('photo as a_photo')->orderBy('id')->get();
        $salles = $catalogue->filter(fn ($salle) => $salle->capacite >= $places
            && (!$outil || in_array($outil, $salle->listeEquipements(), true)))->values();
        $plages = $agenda->jour($salles->pluck('nom')->all(), $jour);
        $date = CarbonImmutable::parse($jour);
        $aujourdhui = $maintenant->startOfDay();
        $premier = $aujourdhui->addDays(7 * intdiv((int) $aujourdhui->diffInDays($date), 7));
        $donnees = compact('salles', 'catalogue', 'plages', 'jour', 'dateMin', 'places', 'outil', 'premier', 'date');

        if ($client) {
            $donnees['alertes'] = $this->alertesNonLues($client);
            $reservations = $client->reservations()->with('salleReservee:nom,tarif_15min')
                ->orderByDesc('id')->paginate(6, ['*'], 'historique')
                ->appends($request->only('jour', 'places', 'outil'))->fragment('compte');

            $edition = null;
            $preuve = Justificatif::duClient($client->id)->exists();
            if ($request->filled('edit')) {
                $edition = $client->reservations()->findOrFail($request->integer('edit'));
                if (!$edition->modifiable()) {
                    return redirect()->route('client')->withErrors(['compte' => 'Cette réservation ne peut plus être modifiée.']);
                }
                $preuve = $preuve || $edition->justificatif()->exists();
            }
            $formulaire = $edition ? [
                'salle' => $edition->salle,
                'date_reservation' => $edition->date_reservation->toDateString(),
                'heure_debut' => substr($edition->heure_debut, 0, 5),
                'heure_fin' => substr($edition->heure_fin, 0, 5),
                'participants' => $edition->participants,
                'equipment' => explode(', ', $edition->equipements ?? ''),
            ] : [
                'salle' => '', 'date_reservation' => $jour, 'heure_debut' => '', 'heure_fin' => '',
                'participants' => $places, 'equipment' => $outil ? [$outil] : [],
            ];

            // Une plage sélectionnée propose au plus une heure, sans franchir la prochaine réunion.
            if (!$edition && $request->filled('piece')) {
                $piece = $salles->firstWhere('id', $request->integer('piece'));
                foreach ($piece ? $plages[$piece->nom] : [] as [$debut, $fin]) {
                    if ($debut === $request->query('debut')) {
                        $formulaire['salle'] = $piece->nom;
                        $formulaire['heure_debut'] = $debut;
                        $formulaire['heure_fin'] = min($fin, Disponibilites::heure(Disponibilites::minutes($debut) + 60));
                    }
                }
            }
            $donnees += compact('client', 'reservations', 'edition', 'preuve', 'formulaire');
        }

        return response()->view('client', $donnees)->header('Cache-Control', 'private, no-store');
    }

    private function alertesNonLues(User $client)
    {
        return $client->unreadNotifications()->where('type', SalleDesactivee::class)
            ->orderByDesc('id')->get();
    }

    public function notifications(Request $request)
    {
        $client = $request->user();
        $alertes = $this->alertesNonLues($client);
        return response()->json([
            'compte' => (string) $client->id,
            'nombre' => $alertes->count(),
            'html' => view('notifications', compact('alertes'))->render(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function lireNotification(Request $request, string $notification)
    {
        $alerte = $request->user()->notifications()->where('type', SalleDesactivee::class)
            ->findOrFail($notification);
        $alerte->markAsRead();

        return redirect(route('client').'#compte', 303);
    }

    public function horaires(Request $request, Disponibilites $agenda)
    {
        $data = $request->validate([
            'mois' => ['required', 'date_format:Y-m'],
            'salle' => ['required', 'string', 'max:100'],
            'edit' => ['nullable', 'integer', 'min:0'],
        ]);
        $salle = Salle::where('active', true)->where('nom', $data['salle'])->firstOrFail();
        $exclure = null;
        if (!empty($data['edit'])) {
            $edition = $request->user()->reservations()->findOrFail($data['edit']);
            abort_unless($edition->modifiable(), 409);
            $exclure = $edition->id;
        }
        $mois = CarbonImmutable::parse($data['mois'].'-01');
        return response()->json((object) $agenda->mois($salle->nom, $mois, $exclure))
            ->header('Cache-Control', 'private, no-store');
    }
}
