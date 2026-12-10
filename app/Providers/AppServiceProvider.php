<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Inertia::share('espaces', function () {
            $utilisateur = auth()->user();

            if (! $utilisateur) {
                return [];
            }

            $liens = [];

            if ($utilisateur->estActif() && $utilisateur->can('biens.creer')) {
                $liens[] = ['titre' => 'Mes biens', 'url' => '/espace-proprietaire/biens'];
                $liens[] = ['titre' => 'Demandes de visite', 'url' => '/espace-proprietaire/visites'];
                $liens[] = ['titre' => 'Candidatures', 'url' => '/espace-proprietaire/candidatures'];
                $liens[] = ['titre' => 'Contrats', 'url' => '/espace-proprietaire/contrats'];
                $liens[] = ['titre' => 'Paiements', 'url' => '/espace-proprietaire/paiements'];
            }

            if ($utilisateur->can('annonces.moderer')) {
                $liens[] = ['titre' => 'Annonces à valider', 'url' => '/administration/annonces'];
            }

            if ($utilisateur->can('utilisateurs.gerer')) {
                $liens[] = ['titre' => 'Utilisateurs', 'url' => '/administration/utilisateurs'];
            }

            if (! $utilisateur->hasRole('proprietaire') && ! $utilisateur->hasRole('admin')) {
                $liens[] = ['titre' => 'Devenir propriétaire', 'url' => '/devenir-proprietaire'];
            }

            $liens[] = ['titre' => 'Mes candidatures', 'url' => '/mes-candidatures'];

            if ($utilisateur->hasRole('locataire')) {
                $liens[] = ['titre' => 'Mon logement', 'url' => '/mon-logement'];
            }

            $liens[] = ['titre' => 'Mes favoris', 'url' => '/favoris'];

            return $liens;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}