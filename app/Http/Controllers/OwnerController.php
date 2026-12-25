<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Salle;
use App\Services\Statistiques;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class OwnerController extends Controller
{
    public function index(Request $request, Statistiques $stats)
    {
        $salles = Salle::withExists('photo as a_photo')->orderBy('id')->get();
        $edition = $salles->firstWhere('id', $request->integer('modifier'));
        $statuts = ['En attente' => 'pending', 'Confirmée' => 'available', 'Refusée' => 'declined', 'Annulée' => 'cancelled'];
        $q = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 150) : '';
        $statut = in_array($request->query('statut'), array_keys($statuts), true) ? $request->query('statut') : '';
        $date = Validator::make($request->query(), ['date' => 'required|date_format:Y-m-d'])->passes()
            ? $request->query('date') : '';

        $demandes = Reservation::with(['salleReservee:nom,tarif_15min', 'justificatif:reservation_id,id_carte,mime'])
            ->when($statut, fn ($query) => $query->where('statut', $statut))
            ->when($date, fn ($query) => $query->where('date_reservation', $date))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($filtre) use ($q) {
                    foreach (['nom', 'email', 'telephone', 'salle', 'objet'] as $colonne) {
                        $filtre->orWhere($colonne, 'like', '%'.$q.'%');
                    }
                });
            })->orderByDesc('id')->paginate(25)->appends(compact('q', 'statut', 'date'))->fragment('demandes');

        return response()->view('owner', compact('salles', 'edition', 'statuts', 'q', 'statut', 'date', 'demandes')
            + $stats->tableau($salles))->header('Cache-Control', 'private, no-store');
    }

    public function decider(Request $request, int $reservation)
    {
        $data = $request->validate([
            'version' => 'required|string|max:32', 'action' => 'required|in:approve,reject',
            'motif' => 'nullable|string|max:300',
        ]);

        $demande = DB::transaction(function () use ($reservation, $data) {
            $nom = Reservation::findOrFail($reservation)->salle;
            $salle = Salle::where('nom', $nom)->lockForUpdate()->first();
            $r = Reservation::lockForUpdate()->findOrFail($reservation);
            if ($r->statut !== 'En attente' || $r->version() !== $data['version'] || $nom !== $r->salle) {
                throw ValidationException::withMessages(['version' => 'Cette demande a changé. Vérifiez son état actuel.'])
                    ->redirectTo(route('owner'));
            }
            $accord = $data['action'] === 'approve';
            $r->statut = $accord ? 'Confirmée' : 'Refusée';
            $r->motif_refus = $accord ? null : ($data['motif'] ?? null);
            if ($accord && $salle?->tarif_15min !== null) {
                $r->tarif_15min = $salle->tarif_15min;
                $r->salle_facturee = $salle->nom;
                $r->date_facture = now()->toDateString();
            }
            $r->save();
            return $r;
        }, 3);

        $message = $demande->statut === 'Confirmée' ? 'Réservation confirmée.' : 'Réservation refusée.';
        if (!in_array(config('mail.default'), ['log', 'array'], true)) {
            try {
                $texte = "Bonjour {$demande->nom},\n\nVotre réservation n° {$demande->id} est ".mb_strtolower($demande->statut)
                    .".\n{$demande->salle} · ".$demande->date_reservation->format('d/m/Y')
                    .' · '.substr($demande->heure_debut, 0, 5).' – '.substr($demande->heure_fin, 0, 5)
                    .($demande->motif_refus ? "\nMotif : ".$demande->motif_refus : '');
                Mail::raw($texte, fn ($mail) => $mail->to($demande->email)->subject('Roomly – Votre réservation'));
            } catch (\Throwable) {
                $message .= ' Envoi de l’e-mail impossible.';
            }
        } else {
            $message .= ' Envoi des e-mails désactivé en local.';
        }

        return redirect(route('owner', $request->only('q', 'statut', 'date', 'page')).'#demandes')
            ->with('decision', $message);
    }
}
