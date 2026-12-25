<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Illuminate\Http\Request;
use TCPDF;

class ConfirmationController extends Controller
{
    public function download(Request $request, int $id)
    {
        // 1. Vérifier la réservation et son propriétaire

        $reservation = Reservation::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->where('statut', 'Confirmée')
            ->firstOrFail();

        // 2. Préparer les données

        $salle = $reservation->salle_facturee
            ?? $reservation->salle;

        $date = $reservation->date_reservation
            ->format('d/m/Y');

        $debut = substr($reservation->heure_debut, 0, 5);

        $fin = substr($reservation->heure_fin, 0, 5);

        $facture = $reservation->tarif_15min !== null;

        $titre = $facture
            ? 'Facture N° R-' . $reservation->id
            : 'Confirmation de réservation';

        // 3. Créer le document PDF

        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8');

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        $pdf->SetTitle($titre);
        $pdf->SetAuthor('Roomly');

        $pdf->SetMargins(20, 18, 20);

        $pdf->SetAutoPageBreak(true, 20);

        $pdf->AddPage();

        // 4. Logo Roomly

        $pdf->SetFont('dejavusans', 'B', 25);

        $pdf->SetTextColor(37, 99, 235);

        $pdf->Cell(80, 15, 'Roomly');

        $pdf->SetFont('dejavusans', '', 10);

        $pdf->Cell(
            0,
            15,
            'Réservation confirmée',
            0,
            1,
            'R'
        );

        $pdf->SetDrawColor(211, 224, 245);

        $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());

        $pdf->Ln(8);

        // 5. Titre du document

        $pdf->SetTextColor(20, 36, 58);

        $pdf->SetFont('dejavusans', 'B', 19);

        $pdf->MultiCell(0, 12, $titre);

        $pdf->SetFont('dejavusans', '', 11);

        if ($facture && $reservation->date_facture) {

            $pdf->MultiCell(
                0,
                9,
                'Émise le ' .
                $reservation->date_facture->format('d/m/Y')
            );
        }

        $pdf->Ln(5);

        // 6. Informations du client

        $pdf->MultiCell(
            0,
            9,
            'Client : ' . $reservation->nom
        );

        $pdf->MultiCell(
            0,
            9,
            'Salle : ' . $salle
        );

        $pdf->MultiCell(
            0,
            9,
            'Date : ' . $date
        );

        $pdf->MultiCell(
            0,
            9,
            'Horaire : ' . $debut . ' - ' . $fin
            . ' (Casablanca)'
        );

        $pdf->Ln(8);

        // 7. Calcul et affichage de la facture

        if ($facture) {

            $tranches = $reservation->nombreTranches();
            $totalCentimes = $reservation->totalCentimes();

            $tarif = number_format(
                (float) $reservation->tarif_15min,
                2,
                ',',
                ' '
            );

            $total = number_format(
                $totalCentimes / 100,
                2,
                ',',
                ' '
            );

            $pdf->SetFillColor(235, 242, 255);

            $pdf->SetFont('dejavusans', 'B', 11);

            $pdf->Cell(
                85, 12, 'Tranches de 15 minutes',
                0, 0, 'C', true
            );

            $pdf->Cell(
                85, 12, 'Tarif unitaire',
                0, 1, 'C', true
            );

            $pdf->SetFont('dejavusans', '', 11);

            $pdf->Cell(85, 12, $tranches, 0, 0, 'C');

            $pdf->Cell(
                85, 12, $tarif . ' MAD',
                0, 1, 'C'
            );

            $pdf->SetFillColor(37, 99, 235);

            $pdf->SetTextColor(255, 255, 255);

            $pdf->SetFont('dejavusans', 'B', 13);

            $pdf->Cell(
                85, 14, 'Total',
                0, 0, 'C', true
            );

            $pdf->Cell(
                85, 14, $total . ' MAD',
                0, 1, 'C', true
            );

            $pdf->Ln(10);
        }

        // 8. Détails de la réservation

        $pdf->SetTextColor(20, 36, 58);

        $pdf->SetFont('dejavusans', 'B', 13);

        $pdf->MultiCell(
            0,
            10,
            'Détails de la réservation'
        );

        $pdf->SetFont('dejavusans', '', 10);

        $pdf->MultiCell(
            0,
            8,
            'Objet : ' . $reservation->objet
        );

        $pdf->MultiCell(
            0,
            8,
            'Participants : ' . $reservation->participants
        );

        if ($reservation->equipements) {

            $pdf->MultiCell(
                0,
                8,
                'Équipements : ' . $reservation->equipements
            );
        }

        $pdf->Ln(12);

        $pdf->SetTextColor(100, 116, 139);

        $pdf->MultiCell(
            0,
            8,
            'Merci pour votre confiance.',
            0,
            'C'
        );

        // 9. Télécharger le document

        $nomFichier = $facture
            ? "Roomly-facture-{$id}.pdf"
            : "Roomly-confirmation-{$id}.pdf";

        $contenu = $pdf->Output('', 'S');
        // Depuis le compte, le navigateur prépare le fichier sans quitter la page.
        if ($request->routeIs('reservation.document')) {
            return response()->json([
                'nom' => $nomFichier,
                'contenu' => base64_encode($contenu),
            ])->header('Cache-Control', 'private, no-store')
                ->header('X-Content-Type-Options', 'nosniff');
        }

        return response($contenu, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header(
                'Content-Disposition',
                'attachment; filename="' . $nomFichier . '"'
            )
            ->header('Cache-Control', 'private, no-store');
    }
}
