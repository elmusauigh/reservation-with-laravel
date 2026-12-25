<?php

namespace App\Http\Controllers;

use App\Models\Justificatif;
use App\Services\Fichiers;
use Illuminate\Http\Request;

class JustificatifController extends Controller
{
    // Route protégée par les middlewares auth et owner.
    public function show(Request $request, int $reservation)
    {
        $piece = Justificatif::findOrFail($reservation);
        $mime = $piece->mime;
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'][$mime] ?? null;
        $contenu = Fichiers::contenu($piece);
        abort_unless($extension && $contenu && (new \finfo(FILEINFO_MIME_TYPE))->buffer($contenu) === $mime, 415);

        $apercu = $request->boolean('apercu');
        $mode = $apercu ? 'inline' : 'attachment';
        return response($contenu, 200, [
            'Content-Type' => $apercu ? $mime : 'application/octet-stream',
            'Content-Disposition' => $mode.'; filename="justificatif.'.$extension.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Cross-Origin-Resource-Policy' => 'same-origin',
            'Content-Security-Policy' => "frame-ancestors 'self'; script-src 'none'; base-uri 'none'; form-action 'none'",
        ]);
    }
}
