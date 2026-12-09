<?php

namespace App\Http\Controllers;

use App\Models\Bien;
use App\Support\PresentateurBien;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Favoris : liste personnelle de l'utilisateur connecté (aucune donnée d'un autre utilisateur n'est accessible). */
class FavoriController
{
    private const MAX_FAVORIS = 200;

    public function index(Request $request): Response
    {
        $favoris = $request->user()->favoris()
            ->where('biens.statut', 'disponible')
            ->whereHas('annonces', fn ($q) => $q->publiees())
            ->with(['ville:id,nom', 'categorie:id,nom', 'media'])
            ->orderByDesc('favoris.id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Bien $bien) => PresentateurBien::carte($bien, [$bien->id]));

        return Inertia::render('favoris/Index', ['favoris' => $favoris]);
    }

    public function ajouter(Request $request, Bien $bien): RedirectResponse
    {
        // Seuls les biens réellement visibles au public peuvent être mis en favori
        abort_unless($bien->statut === 'disponible' && $bien->annonces()->publiees()->exists(), 404);

        $utilisateur = $request->user();

        if ($utilisateur->favoris()->count() >= self::MAX_FAVORIS) {
            return back()->withErrors(['favoris' => 'Vous avez atteint la limite de ' . self::MAX_FAVORIS . ' favoris.']);
        }

        $utilisateur->favoris()->syncWithoutDetaching([$bien->id]);

        return back();
    }

    public function retirer(Request $request, Bien $bien): RedirectResponse
    {
        $request->user()->favoris()->detach($bien->id);

        return back();
    }
}
