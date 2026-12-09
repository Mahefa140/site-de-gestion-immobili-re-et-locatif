<?php

namespace App\Http\Controllers\Proprietaire;

use App\Models\Bien;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PhotoBienController
{
    private const MAX_PHOTOS = 15;

    public function store(Request $request, Bien $bien): RedirectResponse
    {
        Gate::authorize('update', $bien);

        $request->validate([
            'photos'   => ['required', 'array', 'min:1', 'max:10'],
            // Contrôle du type RÉEL du fichier ; SVG volontairement exclu (risque XSS)
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
        ], [
            'photos.*.mimes'      => 'Formats acceptés : JPG, PNG ou WebP.',
            'photos.*.max'        => 'Chaque photo doit faire 5 Mo au maximum.',
            'photos.*.dimensions' => 'Dimensions maximales : 6000 × 6000 pixels.',
            'photos.*.file'       => 'Fichier invalide.',
        ]);

        $fichiers = $request->file('photos');

        if ($bien->getMedia('photos')->count() + count($fichiers) > self::MAX_PHOTOS) {
            return back()->withErrors(['photos' => 'Un bien ne peut pas avoir plus de ' . self::MAX_PHOTOS . ' photos.']);
        }

        foreach ($fichiers as $fichier) {
            $bien->addMedia($fichier)
                ->usingFileName((string) Str::uuid() . '.' . $fichier->extension()) // nom aléatoire : jamais le nom d'origine
                ->toMediaCollection('photos');
        }

        return back()->with('succes', count($fichiers) > 1 ? 'Photos ajoutées.' : 'Photo ajoutée.');
    }

    public function destroy(Bien $bien, int $photo): RedirectResponse
    {
        Gate::authorize('update', $bien);

        // La photo doit appartenir à CE bien : impossible de supprimer celle d'un autre
        $bien->media()->where('collection_name', 'photos')->whereKey($photo)->firstOrFail()->delete();

        return back()->with('succes', 'Photo supprimée.');
    }

    /** La première photo est l'image principale : on place la photo choisie en tête. */
    public function principale(Bien $bien, int $photo): RedirectResponse
    {
        Gate::authorize('update', $bien);

        $ids = $bien->getMedia('photos')->pluck('id')->all();
        abort_unless(in_array($photo, $ids, true), 404);

        $nouvelOrdre = array_merge([$photo], array_values(array_diff($ids, [$photo])));
        Media::setNewOrder($nouvelOrdre);

        return back()->with('succes', 'Image principale définie.');
    }
}
