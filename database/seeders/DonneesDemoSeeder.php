<?php

namespace Database\Seeders;

use App\Models\Annonce;
use App\Models\Bien;
use App\Models\CategorieBien;
use App\Models\Equipement;
use App\Models\User;
use App\Models\Ville;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Données FICTIVES pour voir le catalogue en développement.
 * Lancer : php artisan db:seed --class=DonneesDemoSeeder
 * Refuse de s'exécuter hors environnement "local".
 */
class DonneesDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->error('Seeder de démonstration réservé à l\'environnement local.');

            return;
        }

        foreach (['Antananarivo', 'Antsirabe', 'Toamasina', 'Mahajanga', 'Fianarantsoa'] as $nom) {
            Ville::firstOrCreate(['nom' => $nom], ['est_active' => true]);
        }

        $equipements = [];
        foreach (['Eau courante', 'Électricité', 'Parking', 'Jardin', 'Internet'] as $nom) {
            $equipements[$nom] = Equipement::firstOrCreate(['nom' => $nom])->id;
        }

        // Propriétaire fictif : mot de passe aléatoire, personne ne peut s'y connecter
        $proprietaire = User::firstOrCreate(
            ['email' => 'proprietaire.demo@exemple.test'],
            ['name' => 'Propriétaire Démo', 'password' => Str::random(40), 'statut' => 'actif']
        );
        $proprietaire->forceFill(['email_verified_at' => now()])->save();
        $proprietaire->assignRole('proprietaire');

        $biens = [
            ['appartement', 'Antananarivo', 'Appartement lumineux 3 pièces', 'Ivandry', 72, 3, 2, 1, false, 1200000, 100000, 2400000, ['Eau courante', 'Électricité', 'Internet', 'Parking']],
            ['maison', 'Antsirabe', 'Maison avec jardin', 'Ambohimena', 140, 5, 3, 2, false, 900000, 50000, 1800000, ['Eau courante', 'Électricité', 'Jardin']],
            ['studio', 'Antananarivo', 'Studio meublé centre-ville', 'Analakely', 28, 1, 1, 1, true, 450000, 30000, 900000, ['Eau courante', 'Électricité', 'Internet']],
            ['local-commercial', 'Toamasina', 'Local commercial près du port', 'Centre', 85, 2, 0, 1, false, 1500000, 150000, 3000000, ['Eau courante', 'Électricité']],
            ['chambre', 'Fianarantsoa', 'Chambre étudiante', 'Tsianolondroa', 14, 1, 1, 1, true, 150000, 10000, 150000, ['Eau courante', 'Électricité']],
        ];

        foreach ($biens as [$cat, $ville, $titre, $quartier, $surface, $pieces, $chambres, $sdb, $meuble, $loyer, $charges, $depot, $equip]) {
            $slug = Str::slug($titre . ' ' . $ville);

            $bien = Bien::firstWhere('slug', $slug) ?? new Bien;
            $bien->fill([
                'categorie_id'   => CategorieBien::where('slug', $cat)->value('id'),
                'ville_id'       => Ville::where('nom', $ville)->value('id'),
                'titre'          => $titre,
                'slug'           => $slug,
                'description'    => 'Bien fictif créé pour la démonstration.',
                'quartier'       => $quartier,
                'surface_m2'     => $surface,
                'nb_pieces'      => $pieces,
                'nb_chambres'    => $chambres,
                'nb_salles_bain' => $sdb,
                'est_meuble'     => $meuble,
                'loyer'          => $loyer,
                'charges'        => $charges,
                'depot_garantie' => $depot,
                'devise'         => 'MGA',
                'periodicite'    => 'mensuelle',
                'conditions'     => 'Dépôt de garantie équivalent à deux mois de loyer.',
            ]);
            // Champs protégés (hors $fillable) : fixés par le serveur
            $bien->proprietaire_id = $proprietaire->id;
            $bien->statut = 'disponible';
            $bien->save();

            $bien->equipements()->sync(array_map(fn ($n) => $equipements[$n], $equip));

            if (! $bien->annonces()->exists()) {
                $annonce = new Annonce(['titre' => $titre, 'contenu' => 'Annonce fictive de démonstration.']);
                $annonce->bien_id = $bien->id;
                $annonce->statut = 'publiee';
                $annonce->publiee_le = now();
                $annonce->save();
            }
        }
    }
}
