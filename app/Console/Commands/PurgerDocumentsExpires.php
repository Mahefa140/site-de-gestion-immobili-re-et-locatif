<?php

namespace App\Console\Commands;

use App\Models\Document;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgerDocumentsExpires extends Command
{
    protected $signature = 'documents:purger';

    protected $description = 'Supprime les documents privés dont la durée de conservation est dépassée (fichier et enregistrement).';

    public function handle(): int
    {
        $supprimes = 0;

        Document::withTrashed()
            ->whereNotNull('conserver_jusqu_au')
            ->where('conserver_jusqu_au', '<', today())
            ->chunkById(100, function ($documents) use (&$supprimes) {
                foreach ($documents as $document) {
                    Storage::disk('local')->delete($document->fichier_chemin);
                    $document->forceDelete();
                    $supprimes++;
                }
            });

        $this->info("{$supprimes} document(s) supprimé(s).");

        return self::SUCCESS;
    }
}
