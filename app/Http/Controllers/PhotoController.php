<?php

namespace App\Http\Controllers;

use App\Models\Salle;
use App\Http\Requests\PhotoRequest;
use App\Models\PhotoSalle;
use App\Services\Fichiers;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PhotoController extends Controller
{
    public function show(Request $request, Salle $salle): Response
    {
        abort_unless($salle->active || $request->user()?->is_owner, 404);

        $photo = $salle->photo()->firstOrFail();
        abort_unless(in_array($photo->mime, ['image/jpeg', 'image/png'], true), 404);

        $image = Fichiers::contenu($photo);
        abort_if($image === null || $image === '', 404);

        // Ne pas transmettre un autre type de fichier sous une étiquette JPG ou PNG.
        $infos = @getimagesizefromstring($image);
        abort_unless(($infos['mime'] ?? null) === $photo->mime, 404);

        $reponse = response($image, 200, [
            'Content-Type' => $photo->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
        ]);

        // Le navigateur peut réutiliser l'image si son contenu n'a pas changé.
        $reponse->setEtag(hash('sha256', $image));
        $reponse->isNotModified($request);

        return $reponse;
    }

    public function store(PhotoRequest $request, Salle $salle)
    {
        DB::transaction(function () use ($request, $salle) {
            Salle::lockForUpdate()->findOrFail($salle->id);
            $photo = PhotoSalle::firstOrNew(['salle_id' => $salle->id]);
            Fichiers::enregistrer($photo, $request->file('photo'));
        });

        return redirect(route('owner').'#salles')->with('salle_message', 'Photo enregistrée.');
    }
}
