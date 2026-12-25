<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReservationRequest;
use App\Models\Justificatif;
use App\Models\Reservation;
use App\Models\Salle;
use App\Services\Fichiers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    public function enregistrer(ReservationRequest $request, ?int $reservation = null)
    {
        $data = $request->validated();
        $client = $request->user();

        $id = DB::transaction(function () use ($request, $client, $data, $reservation) {
            // Verrou unique pour toutes les écritures concernant cette salle.
            $salle = Salle::where('nom', $data['salle'])->where('active', true)->lockForUpdate()->first();
            if (!$salle || $data['participants'] > $salle->capacite) {
                throw ValidationException::withMessages(['salle' => 'Salle indisponible ou capacité dépassée.']);
            }
            $choix = $data['equipment'] ?? [];
            if (array_diff($choix, $salle->listeEquipements())) {
                throw ValidationException::withMessages(['equipment' => 'Un équipement demandé est indisponible dans cette salle.']);
            }

            $demande = new Reservation();
            if ($reservation !== null) {
                $demande = $client->reservations()->lockForUpdate()->findOrFail($reservation);
                if (!$demande->modifiable() || $data['version'] !== $demande->version()) {
                    throw ValidationException::withMessages(['version' => 'Cette demande a changé. Consultez son état avant de la modifier.']);
                }
            }

            if ($data['date_reservation'].' '.$data['heure_debut'] <= now()->format('Y-m-d H:i')) {
                throw ValidationException::withMessages(['heure_debut' => 'Choisissez un créneau futur.']);
            }
            $conflit = $salle->reservations()
                ->where('date_reservation', $data['date_reservation'])
                ->whereIn('statut', Reservation::OCCUPE)
                ->where('heure_debut', '<', $data['heure_fin'].':00')
                ->where('heure_fin', '>', $data['heure_debut'].':00')
                ->when($reservation, fn ($q) => $q->where('id', '<>', $reservation))
                ->lockForUpdate()->first(['id']);
            if ($conflit) {
                throw ValidationException::withMessages(['heure_debut' => 'Ce créneau vient d’être réservé. Choisissez un autre horaire.']);
            }

            $demande->forceFill([
                'user_id' => $client->id, 'nom' => $client->nom, 'email' => $client->email,
                'telephone' => $data['telephone'] ?? null, 'objet' => $data['objet'],
                'salle' => $salle->nom, 'participants' => $data['participants'],
                'date_reservation' => $data['date_reservation'],
                'heure_debut' => $data['heure_debut'].':00', 'heure_fin' => $data['heure_fin'].':00',
                'equipements' => implode(', ', $choix), 'informations' => $data['informations'] ?? null,
                'statut' => 'En attente', 'motif_refus' => null,
                'tarif_15min' => null, 'salle_facturee' => null, 'date_facture' => null,
            ])->save();

            if ($request->hasFile('fichier')) {
                $piece = Justificatif::firstOrNew(['reservation_id' => $demande->id]);
                $piece->id_carte = $data['id_carte'];
                Fichiers::enregistrer($piece, $request->file('fichier'));
            } elseif (!$demande->justificatif()->exists() && !Justificatif::reutiliserPour($demande)) {
                throw ValidationException::withMessages(['fichier' => 'Indiquez votre numéro de carte et joignez un justificatif.']);
            }
            // Une modification du justificatif seul doit aussi invalider une décision en cours.
            if ($reservation) {
                DB::table('reservations')->where('id', $reservation)
                    ->update(['date_modification' => now()->format('Y-m-d H:i:s.u')]);
            }
            return $demande->id;
        }, 3);

        return redirect(route('client').'#compte', 303)->with('demande', $id);
    }

    public function annuler(Request $request, int $reservation)
    {
        $annulee = DB::transaction(function () use ($request, $reservation) {
            $demande = $request->user()->reservations()->lockForUpdate()->findOrFail($reservation);
            if (!$demande->modifiable()) {
                return false;
            }
            $demande->statut = 'Annulée';
            return $demande->save();
        });

        $retour = redirect(route('client').'#compte', 303);
        return $annulee ? $retour->with('annulation', 'Réservation annulée. Le créneau est libre.')
            : $retour->withErrors(['compte' => 'Cette réservation ne peut plus être annulée.']);
    }
}
