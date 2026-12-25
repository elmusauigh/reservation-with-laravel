<?php

namespace App\Services;

use App\Models\Justificatif;
use App\Models\PhotoSalle;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class Fichiers
{
    private const TAILLE_BLOC = 256 * 1024;

    // À appeler dans la transaction qui verrouille la salle ou la réservation.
    public static function enregistrer(PhotoSalle|Justificatif $document, UploadedFile $fichier): void
    {
        $image = $document instanceof PhotoSalle;
        $mime = $fichier->getMimeType();
        $contenu = $fichier->get();
        $valide = is_string($contenu) && (
            (in_array($mime, ['image/jpeg', 'image/png'], true)
                && (@getimagesizefromstring($contenu)['mime'] ?? null) === $mime)
            || (!$image && $mime === 'application/pdf' && str_starts_with($contenu, '%PDF-'))
        );
        if (!$valide) {
            throw ValidationException::withMessages([
                ($image ? 'photo' : 'fichier') => 'Le fichier est illisible ou son format est incorrect.',
            ]);
        }

        $document->mime = $mime;
        $document->contenu = substr($contenu, 0, self::TAILLE_BLOC);
        $document->save();
        $document->blocs()->delete();
        $reste = substr($contenu, self::TAILLE_BLOC);
        foreach (str_split($reste, self::TAILLE_BLOC) as $position => $bloc) {
            $document->blocs()->getQuery()->insert([
                $document->getKeyName() => $document->getKey(),
                'position_bloc' => $position,
                'contenu' => $bloc,
            ]);
        }
    }

    public static function contenu(PhotoSalle|Justificatif $document): ?string
    {
        $contenu = $document->contenu;
        foreach ($document->blocs()->get(['position_bloc', 'contenu']) as $position => $bloc) {
            if ((int) $bloc->position_bloc !== $position) {
                return null;
            }
            $contenu .= $bloc->contenu;
        }
        return $contenu;
    }
}
