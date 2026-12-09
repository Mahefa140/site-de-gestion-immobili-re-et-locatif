<?php

namespace App\Http\Controllers\Administration;

use App\Models\User;
use App\Notifications\DemandeProprietaireTraiteeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Gestion des comptes : demandes propriétaire, suspension, rôles. Chaque changement est tracé. */
class UtilisateurController
{
    private const ROLES = ['admin', 'proprietaire', 'locataire'];

    private const STATUTS = ['actif', 'en_attente', 'suspendu'];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $filtres = $request->validate([
            'q'      => ['nullable', 'string', 'max:100'],
            'role'   => ['nullable', Rule::in([...self::ROLES, 'aucun', 'demande'])],
            'statut' => ['nullable', Rule::in(self::STATUTS)],
        ]);

        $utilisateurs = User::query()
            ->with('roles:id,name')
            ->when($filtres['q'] ?? null, function ($q, $terme) {
                $like = '%' . addcslashes($terme, '%_\\') . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when(($filtres['role'] ?? null) === 'demande', fn ($q) => $this->avecDemande($q))
            ->when(($filtres['role'] ?? null) === 'aucun', fn ($q) => $q->doesntHave('roles'))
            ->when(in_array($filtres['role'] ?? null, self::ROLES, true), fn ($q) => $q->role($filtres['role']))
            ->when($filtres['statut'] ?? null, fn ($q, $s) => $q->where('statut', $s))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id'        => $u->id,
                'nom'       => $u->name,
                'email'     => $u->email,
                'telephone' => $u->telephone,
                'statut'    => $u->statut,
                'roles'     => $u->roles->pluck('name')->values(),
                'demande'   => $u->demande_proprietaire_le !== null && ! $u->roles->contains('name', 'proprietaire'),
                'cree_le'   => $u->created_at?->toIso8601String(),
            ]);

        return Inertia::render('administration/utilisateurs/Index', [
            'utilisateurs' => $utilisateurs,
            'filtres'      => $filtres,
            'demandes'     => $this->avecDemande(User::query())->count(),
            'moi'          => $request->user()->id,
            'succes'       => session('succes'),
        ]);
    }

    public function validerProprietaire(Request $request, User $utilisateur): RedirectResponse
    {
        Gate::authorize('gerer', $utilisateur);

        if ($utilisateur->demande_proprietaire_le === null || $utilisateur->hasRole('proprietaire')) {
            return back()->withErrors(['utilisateur' => 'Aucune demande propriétaire en cours pour ce compte.']);
        }

        if ($utilisateur->statut === 'suspendu') {
            return back()->withErrors(['utilisateur' => 'Réactivez d\'abord ce compte suspendu.']);
        }

        DB::transaction(function () use ($utilisateur) {
            $utilisateur->assignRole('proprietaire');
            $utilisateur->statut = 'actif';
            $utilisateur->save();
        });

        $this->tracer($request, $utilisateur, 'demande propriétaire acceptée');
        $utilisateur->notify(new DemandeProprietaireTraiteeNotification(true));

        return back()->with('succes', 'Compte propriétaire validé.');
    }

    public function refuserProprietaire(Request $request, User $utilisateur): RedirectResponse
    {
        Gate::authorize('gerer', $utilisateur);

        if ($utilisateur->demande_proprietaire_le === null || $utilisateur->hasRole('proprietaire')) {
            return back()->withErrors(['utilisateur' => 'Aucune demande propriétaire en cours pour ce compte.']);
        }

        $utilisateur->forceFill(['demande_proprietaire_le' => null])->save();

        $this->tracer($request, $utilisateur, 'demande propriétaire refusée');
        $utilisateur->notify(new DemandeProprietaireTraiteeNotification(false));

        return back()->with('succes', 'Demande refusée.');
    }

    public function suspendre(Request $request, User $utilisateur): RedirectResponse
    {
        Gate::authorize('gerer', $utilisateur);

        if ($utilisateur->hasRole('admin') && $this->autresAdminsActifs($utilisateur) === 0) {
            return back()->withErrors(['utilisateur' => 'Impossible : ce compte est le dernier administrateur actif.']);
        }

        $utilisateur->statut = 'suspendu';
        $utilisateur->save();

        $this->tracer($request, $utilisateur, 'compte suspendu');

        return back()->with('succes', 'Compte suspendu : la personne est déconnectée à sa prochaine action.');
    }

    public function reactiver(Request $request, User $utilisateur): RedirectResponse
    {
        Gate::authorize('gerer', $utilisateur);

        $utilisateur->statut = 'actif';
        $utilisateur->save();

        $this->tracer($request, $utilisateur, 'compte réactivé');

        return back()->with('succes', 'Compte réactivé.');
    }

    public function roles(Request $request, User $utilisateur): RedirectResponse
    {
        Gate::authorize('attribuerRoles', $utilisateur);

        $donnees = $request->validate([
            'roles'   => ['present', 'array'],
            'roles.*' => ['string', Rule::in(self::ROLES)],
        ]);

        $nouveaux = array_values(array_unique($donnees['roles']));

        if ($utilisateur->hasRole('admin') && ! in_array('admin', $nouveaux, true) && $this->autresAdminsActifs($utilisateur) === 0) {
            return back()->withErrors(['roles' => 'Impossible : ce compte est le dernier administrateur actif.']);
        }

        $avant = $utilisateur->getRoleNames()->all();
        $utilisateur->syncRoles($nouveaux);

        $this->tracer($request, $utilisateur, 'rôles modifiés', ['avant' => $avant, 'apres' => $nouveaux]);

        return back()->with('succes', 'Rôles enregistrés.');
    }

    /** Comptes ayant demandé à devenir propriétaire sans l'être encore. */
    private function avecDemande($requete)
    {
        return $requete->whereNotNull('demande_proprietaire_le')
            ->whereDoesntHave('roles', fn ($r) => $r->where('name', 'proprietaire'));
    }

    private function autresAdminsActifs(User $utilisateur): int
    {
        return User::role('admin')->where('statut', 'actif')->whereKeyNot($utilisateur->id)->count();
    }

    /** Journal d'audit : qui a fait quoi sur quel compte. */
    private function tracer(Request $request, User $cible, string $description, array $proprietes = []): void
    {
        activity('utilisateurs')
            ->causedBy($request->user())
            ->performedOn($cible)
            ->withProperties($proprietes)
            ->log($description);
    }
}
