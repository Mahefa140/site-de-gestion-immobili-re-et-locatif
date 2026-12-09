<?php

namespace App\Http\Controllers\Proprietaire;

use App\Models\Visite;
use App\Notifications\VisiteTraiteeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

/** Traitement des demandes de visite des biens du propriétaire connecté. */
class VisiteController
{
    private const STATUTS = ['en_attente', 'confirmee', 'refusee', 'annulee', 'effectuee'];

    /** Transitions autorisées (contrôlées côté serveur). */
    private const TRANSITIONS = [
        'confirmer' => ['de' => ['en_attente'], 'vers' => 'confirmee', 'message' => 'Visite confirmée.'],
        'refuser'   => ['de' => ['en_attente'], 'vers' => 'refusee',   'message' => 'Demande refusée.'],
        'terminer'  => ['de' => ['confirmee'],  'vers' => 'effectuee', 'message' => 'Visite marquée comme effectuée.'],
        'annuler'   => ['de' => ['confirmee'],  'vers' => 'annulee',   'message' => 'Visite annulée.'],
    ];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Visite::class);

        $statut = in_array($request->query('statut'), self::STATUTS, true) ? $request->query('statut') : 'en_attente';
        $proprietaireId = $request->user()->id;

        // Périmètre strict : uniquement les visites des biens de CE propriétaire
        $base = Visite::query()->whereHas('bien', fn ($q) => $q->where('proprietaire_id', $proprietaireId));

        $visites = (clone $base)
            ->where('statut', $statut)
            ->with('bien:id,titre,slug')
            ->orderBy('souhait_debut')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Visite $v) => [
                'id'            => $v->id,
                'bien'          => $v->bien?->titre,
                'nom'           => $v->nom_visiteur,
                'email'         => $v->email_visiteur,
                'telephone'     => $v->telephone_visiteur,
                'message'       => $v->message,
                'souhait_debut' => $v->souhait_debut?->toIso8601String(),
                'souhait_saisie' => $v->souhait_debut?->format('Y-m-d\TH:i'),
                'souhait_fin'   => $v->souhait_fin?->toIso8601String(),
                'confirmee_le'  => $v->confirmee_le?->toIso8601String(),
                'statut'        => $v->statut,
                'notes'         => $v->notes_resultat,
            ]);

        return Inertia::render('proprietaire/visites/Index', [
            'visites'   => $visites,
            'statut'    => $statut,
            'compteurs' => (clone $base)->selectRaw('statut, count(*) as total')->groupBy('statut')->pluck('total', 'statut'),
            'succes'    => session('succes'),
        ]);
    }

    public function confirmer(Request $request, Visite $visite): RedirectResponse
    {
        Gate::authorize('traiter', $visite);

        $donnees = $request->validate([
            'confirmee_le' => ['required', 'date', 'after:now'],
        ], [
            'confirmee_le.required' => 'Choisissez la date et l\'heure de la visite.',
            'confirmee_le.after'    => 'Choisissez une date et une heure à venir.',
        ]);

        return $this->transiter($visite, 'confirmer', ['confirmee_le' => $donnees['confirmee_le']]);
    }

    public function refuser(Request $request, Visite $visite): RedirectResponse
    {
        Gate::authorize('traiter', $visite);

        $donnees = $request->validate(['motif' => ['nullable', 'string', 'max:500']]);

        return $this->transiter($visite, 'refuser', ['notes_resultat' => $donnees['motif'] ?? null]);
    }

    public function terminer(Visite $visite): RedirectResponse
    {
        Gate::authorize('traiter', $visite);

        return $this->transiter($visite, 'terminer', []);
    }

    public function annuler(Request $request, Visite $visite): RedirectResponse
    {
        Gate::authorize('traiter', $visite);

        $donnees = $request->validate(['motif' => ['nullable', 'string', 'max:500']]);

        return $this->transiter($visite, 'annuler', ['notes_resultat' => $donnees['motif'] ?? null]);
    }

    private function transiter(Visite $visite, string $action, array $champs): RedirectResponse
    {
        $regle = self::TRANSITIONS[$action];
        $erreur = null;
        $maj = null;

        DB::transaction(function () use ($visite, $regle, $champs, &$erreur, &$maj) {
            $v = Visite::query()->lockForUpdate()->with('bien:id,titre')->findOrFail($visite->id);

            if (! in_array($v->statut, $regle['de'], true)) {
                $erreur = 'Cette demande a déjà été traitée ou n\'est plus dans un état permettant cette action.';

                return;
            }

            $v->statut = $regle['vers'];
            $v->traitee_par = request()->user()->id;

            if (isset($champs['confirmee_le'])) {
                $v->confirmee_le = $champs['confirmee_le'];
            }
            if (array_key_exists('notes_resultat', $champs)) {
                $v->notes_resultat = $champs['notes_resultat'];
            }

            $v->save();
            $maj = $v;
        });

        if ($erreur !== null) {
            return back()->withErrors(['visite' => $erreur]);
        }

        // E-mail au visiteur pour une confirmation, un refus ou une annulation.
        // Un échec d'envoi ne doit jamais bloquer la décision du propriétaire.
        if (in_array($regle['vers'], ['confirmee', 'refusee', 'annulee'], true)) {
            try {
                Notification::route('mail', $maj->email_visiteur)->notify(new VisiteTraiteeNotification(
                    titreBien: $maj->bien?->titre ?? 'le bien',
                    decision: $regle['vers'],
                    dateVisite: $maj->confirmee_le?->translatedFormat('l j F Y à H:i'),
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('succes', $regle['message']);
    }
}
