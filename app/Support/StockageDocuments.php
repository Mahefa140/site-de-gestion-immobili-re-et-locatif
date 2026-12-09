<?php

namespace App\Support;

use App\Models\Document;
use App\Models\Parametre;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Stockage des pièces justificatives : disque PRIVÉ (jamais accessible par une URL directe),
 * nom de fichier aléatoire, durée de conservation datée.
 */
class StockageDocuments
{
    public const MAX_PAR_CANDIDATURE = 8;

    public const CATEGORIES = ['identite', 'justificatif_revenus', 'autre'];

    /** Durée de conservation en mois (paramètre « conservation_documents_mois », 12 par défaut, bornée à 1–60). */
    public static function moisConservation(): int
    {
        return max(1, min(60, (int) (Parametre::valeur('conservation_documents_mois', '12') ?? 12)));
    }

    /** @param array<int, UploadedFile> $fichiers */
    public static function enregistrer(Model $cible, array $fichiers, User $auteur, string $categorie): void
    {
        $conserverJusqu = now()->addMonths(self::moisConservation())->toDateString();

        foreach ($fichiers as $fichier) {
            // Informations relevées AVANT le stockage ; l'extension vient du CONTENU du fichier
            $extension = $fichier->extension() ?: 'bin';
            $mime = $fichier->getMimeType() ?: 'application/octet-stream';
            $taille = (int) $fichier->getSize();
            $nomOriginal = Str::limit(basename($fichier->getClientOriginalName()), 250, '');

            $chemin = $fichier->storeAs(
                'documents/' . class_basename($cible) . '/' . $cible->getKey(),
                Str::uuid() . '.' . $extension,
                'local'
            );

            $document = new Document;
            $document->depose_par = $auteur->id;
            $document->documentable_type = $cible->getMorphClass();
            $document->documentable_id = $cible->getKey();
            $document->categorie = in_array($categorie, self::CATEGORIES, true) ? $categorie : 'autre';
            $document->titre = Str::limit(pathinfo($nomOriginal, PATHINFO_FILENAME), 200, '') ?: 'Document';
            $document->fichier_chemin = $chemin;
            $document->nom_original = $nomOriginal;
            $document->type_mime = $mime;
            $document->taille_octets = $taille;
            $document->conserver_jusqu_au = $conserverJusqu;
            $document->save();
        }
    }
}
