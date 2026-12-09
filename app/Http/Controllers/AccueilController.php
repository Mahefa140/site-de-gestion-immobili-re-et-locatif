<?php

namespace App\Http\Controllers;

use App\Models\Bien;
use App\Models\CategorieBien;
use App\Models\Ville;
use App\Support\PresentateurBien;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccueilController
{
    public function __invoke(Request $request): Response
    {
        $visibles = fn () => Bien::query()
            ->where('statut', 'disponible')
            ->whereHas('annonces', fn ($q) => $q->publiees());

        $idsFavoris = PresentateurBien::idsFavoris($request->user());

        // Biens mis en avant d'abord, puis les plus récents
        $vedettes = $visibles()
            ->with(['ville:id,nom', 'categorie:id,nom', 'media'])
            ->withExists(['annonces as est_vedette' => fn ($q) => $q->publiees()->where('est_mise_en_avant', true)])
            ->orderByDesc('est_vedette')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (Bien $bien) => PresentateurBien::carte($bien, $idsFavoris))
            ->values();

        return Inertia::render('accueil/Index', [
            'vedettes'   => $vedettes,
            'total'      => $visibles()->count(),
            'villes'     => Ville::query()->where('est_active', true)->orderBy('nom')->get(['id', 'nom']),
            'categories' => CategorieBien::query()->where('est_active', true)->orderBy('nom')->get(['id', 'nom']),
        ]);
    }
}
