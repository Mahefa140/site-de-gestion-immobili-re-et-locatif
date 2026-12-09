<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Téléchargement des documents privés : toujours derrière la Policy, jamais par URL directe. */
class DocumentController
{
    public function telecharger(Document $document): Response
    {
        Gate::authorize('view', $document);

        abort_unless(Storage::disk('local')->exists($document->fichier_chemin), 404);

        // Nom proposé au téléchargement : assaini (le nom d'origine ne sert jamais de chemin)
        $nom = Str::slug(pathinfo($document->nom_original, PATHINFO_FILENAME)) ?: 'document';
        $extension = pathinfo($document->fichier_chemin, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($document->fichier_chemin, $nom . '.' . $extension, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store',
        ]);
    }
}
