<?php

namespace App\Http\Controllers;

use App\Models\Bien;
use App\Models\Candidature;
use App\Notifications\CandidatureProprietaireNotification;
use App\Support\StockageDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Côté candidat : déposer, suivre, compléter, retirer SA candidature. */
class CandidatureController
{
    private const OUVERTES = ['deposee', 'infos_demandees', 'acceptee'];

    public function create(Request $request, Bien $bien): Response|RedirectResponse
    {
        $this->verifierBienVisible($bien);
        Gate::authorize('deposer', [Candidature::class, $bien]);

        if ($this->candidatureEnCours($request, $bien)) {
            return to_route('candidatures.index')->with('succes', 'Vous avez déjà une candidature en cours pour ce bien.');
        }

        $utilisateur = $request->user();

        return Inertia::render('candidatures/Create', [
            'bien' => [
                'slug'     => $bien->slug,
                'titre'    => $bien->titre,
                'ville'    => $bien->ville?->nom,
                'quartier' => $bien->quartier,
                'loyer'    => (float) $bien->loyer,
                'devise'   => $bien->devise,
            ],
            'utilisateur'      => ['nom' => $utilisateur->name, 'email' => $utilisateur->email, 'telephone' => $utilisateur->telephone],
            'conservation_mois' => StockageDocuments::moisConservation(),
            'max_documents'    => StockageDocuments::MAX_PAR_CANDIDATURE,
        ]);
    }

    public function store(Request $request, Bien $bien): RedirectResponse
    {
        $this->verifierBienVisible($bien);
        Gate::authorize('deposer', [Candidature::class, $bien]);

        if ($this->candidatureEnCours($request, $bien)) {
            return back()->withErrors(['message' => 'Vous avez déjà une candidature en cours pour ce bien.']);
        }

        $donnees = $request->validate([
            'message'                     => ['nullable', 'string', 'max:2000'],
            'date_emmenagement_souhaitee' => ['nullable', 'date', 'after:today', 'before:+2 years'],
            'nb_occupants'                => ['nullable', 'integer', 'min:1', 'max:20'],
            'profession'                  => ['nullable', 'string', 'max:150'],
            'categorie_document'          => ['nullable', Rule::in(StockageDocuments::CATEGORIES)],
            'documents'                   => ['nullable', 'array', 'max:' . StockageDocuments::MAX_PAR_CANDIDATURE],
            'documents.*'                 => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'consentement'                => ['accepted'],
        ], $this->messages());

        $candidature = DB::transaction(function () use ($donnees, $request, $bien) {
            $candidature = new Candidature(collect($donnees)->only(['message', 'date_emmenagement_souhaitee', 'nb_occupants', 'profession'])->all());
            // Champs protégés (hors $fillable) : fixés par le serveur
            $candidature->bien_id = $bien->id;
            $candidature->candidat_id = $request->user()->id;
            $candidature->statut = 'deposee';
            $candidature->save();

            StockageDocuments::enregistrer(
                $candidature,
                $request->file('documents', []),
                $request->user(),
                $donnees['categorie_document'] ?? 'autre'
            );

            return $candidature;
        });

        $bien->proprietaire?->notify(new CandidatureProprietaireNotification($candidature->id, $bien->titre, 'deposee'));

        return to_route('candidatures.show', $candidature)->with('succes', 'Candidature envoyée au propriétaire.');
    }

    public function index(Request $request): Response
    {
        $candidatures = Candidature::query()
            ->where('candidat_id', $request->user()->id)
            ->whereHas('bien')
            ->with('bien:id,titre,slug')
            ->orderByDesc('id')
            ->paginate(15)
            ->through(fn (Candidature $c) => [
                'id'     => $c->id,
                'bien'   => $c->bien?->titre,
                'slug'   => $c->bien?->slug,
                'statut' => $c->statut,
                'depose' => $c->created_at?->toIso8601String(),
            ]);

        return Inertia::render('candidatures/Index', [
            'candidatures' => $candidatures,
            'succes'       => session('succes'),
        ]);
    }

    public function show(Candidature $candidature): Response
    {
        Gate::authorize('consulter', $candidature);

        $candidature->load(['bien:id,titre,slug,statut', 'documents']);

        return Inertia::render('candidatures/Show', [
            'candidature' => [
                'id'             => $candidature->id,
                'statut'         => $candidature->statut,
                'message'        => $candidature->message,
                'profession'     => $candidature->profession,
                'nb_occupants'   => $candidature->nb_occupants,
                'date_emmenagement' => $candidature->date_emmenagement_souhaitee?->format('Y-m-d'),
                'message_proprietaire' => $candidature->motif_decision,
                'depose'         => $candidature->created_at?->toIso8601String(),
                'decide_le'      => $candidature->decidee_le?->toIso8601String(),
            ],
            'bien'       => ['titre' => $candidature->bien?->titre, 'slug' => $candidature->bien?->slug],
            'documents'  => $this->documents($candidature),
            'peut_modifier' => in_array($candidature->statut, ['deposee', 'infos_demandees'], true),
            'conservation_mois' => StockageDocuments::moisConservation(),
            'max_documents' => StockageDocuments::MAX_PAR_CANDIDATURE,
            'succes'     => session('succes'),
        ]);
    }

    /** Le candidat répond à une demande d'informations : message et/ou nouvelles pièces. */
    public function completer(Request $request, Candidature $candidature): RedirectResponse
    {
        Gate::authorize('modifier', $candidature);

        $donnees = $request->validate([
            'message'            => ['nullable', 'string', 'max:2000'],
            'categorie_document' => ['nullable', Rule::in(StockageDocuments::CATEGORIES)],
            'documents'          => ['nullable', 'array', 'max:' . StockageDocuments::MAX_PAR_CANDIDATURE],
            'documents.*'        => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], $this->messages());

        $fichiers = $request->file('documents', []);

        if ($candidature->documents()->count() + count($fichiers) > StockageDocuments::MAX_PAR_CANDIDATURE) {
            return back()->withErrors(['documents' => 'Une candidature ne peut pas avoir plus de ' . StockageDocuments::MAX_PAR_CANDIDATURE . ' documents.']);
        }

        if (blank($donnees['message'] ?? null) && $fichiers === []) {
            return back()->withErrors(['message' => 'Ajoutez un message ou au moins un document.']);
        }

        $reponseAttendue = $candidature->statut === 'infos_demandees';

        DB::transaction(function () use ($candidature, $donnees, $fichiers, $request, $reponseAttendue) {
            if (filled($donnees['message'] ?? null)) {
                $candidature->message = $donnees['message'];
            }
            if ($reponseAttendue) {
                $candidature->statut = 'deposee'; // retourne chez le propriétaire pour nouvel examen
            }
            $candidature->save();

            StockageDocuments::enregistrer($candidature, $fichiers, $request->user(), $donnees['categorie_document'] ?? 'autre');
        });

        if ($reponseAttendue) {
            $candidature->loadMissing('bien.proprietaire');
            $candidature->bien?->proprietaire?->notify(
                new CandidatureProprietaireNotification($candidature->id, $candidature->bien->titre, 'completee')
            );
        }

        return back()->with('succes', 'Informations envoyées au propriétaire.');
    }

    public function retirer(Candidature $candidature): RedirectResponse
    {
        Gate::authorize('modifier', $candidature);

        $candidature->statut = 'retiree';
        $candidature->save();

        return to_route('candidatures.index')->with('succes', 'Candidature retirée.');
    }

    private function verifierBienVisible(Bien $bien): void
    {
        abort_unless($bien->statut === 'disponible' && $bien->annonces()->publiees()->exists(), 404);
    }

    private function candidatureEnCours(Request $request, Bien $bien): bool
    {
        return Candidature::query()
            ->where('bien_id', $bien->id)
            ->where('candidat_id', $request->user()->id)
            ->whereIn('statut', self::OUVERTES)
            ->exists();
    }

    private function documents(Candidature $candidature): array
    {
        return $candidature->documents->map(fn ($d) => [
            'id'        => $d->id,
            'titre'     => $d->titre,
            'categorie' => $d->categorie,
            'taille'    => $d->taille_octets,
            'url'       => '/documents/' . $d->id,
            'conserve_jusqu_au' => $d->conserver_jusqu_au?->format('Y-m-d'),
        ])->values()->all();
    }

    private function messages(): array
    {
        return [
            'documents.max'                 => 'Maximum ' . StockageDocuments::MAX_PAR_CANDIDATURE . ' documents.',
            'documents.*.mimes'             => 'Formats acceptés : PDF, JPG ou PNG.',
            'documents.*.max'               => 'Chaque document doit faire 5 Mo au maximum.',
            'documents.*.file'              => 'Fichier invalide.',
            'date_emmenagement_souhaitee.after'  => 'Choisissez une date à venir.',
            'date_emmenagement_souhaitee.before' => 'Choisissez une date dans les deux prochaines années.',
            'consentement.accepted'         => 'Vous devez accepter la transmission de ces informations au propriétaire.',
        ];
    }
}
