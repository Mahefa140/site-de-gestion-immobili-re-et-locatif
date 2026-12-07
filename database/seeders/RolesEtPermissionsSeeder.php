<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Matrice rôles / permissions (principe du moindre privilège).
 * Une permission dit QUELLE action est permise ; la Policy vérifie ENSUITE
 * que la ressource appartient bien à l'utilisateur (propriétaire, locataire...).
 */
class RolesEtPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
                'utilisateurs.gerer',
                'roles.attribuer',
                'referentiels.gerer',
                'parametres.gerer',
                'biens.creer',
                'biens.modifier',
                'biens.voir_tous',
                'annonces.soumettre',
                'annonces.moderer',
                'visites.gerer',
                'candidatures.deposer',
                'candidatures.traiter',
                'contrats.creer',
                'contrats.voir',
                'contrats.voir_tous',
                'paiements.declarer',
                'paiements.valider',
                'paiements.voir',
                'paiements.voir_tous',
                'quittances.emettre',
                'quittances.voir',
                'depenses.gerer',
                'maintenance.creer',
                'maintenance.traiter',
                'maintenance.voir_toutes',
                'messagerie.utiliser',
                'documents.gerer',
                'rapports.voir',
                'rapports.exporter',
                'journal.voir',
            ];

        foreach ($permissions as $nom) {
            Permission::findOrCreate($nom, 'web');
        }

        Role::findOrCreate('admin', 'web')->syncPermissions($permissions);

        Role::findOrCreate('proprietaire', 'web')->syncPermissions([
                'biens.creer',
                'biens.modifier',
                'annonces.soumettre',
                'visites.gerer',
                'candidatures.traiter',
                'contrats.creer',
                'contrats.voir',
                'paiements.valider',
                'paiements.voir',
                'quittances.emettre',
                'quittances.voir',
                'depenses.gerer',
                'maintenance.traiter',
                'messagerie.utiliser',
                'documents.gerer',
                'rapports.voir',
                'rapports.exporter',
            ]);

        Role::findOrCreate('locataire', 'web')->syncPermissions([
                'candidatures.deposer',
                'contrats.voir',
                'paiements.declarer',
                'paiements.voir',
                'quittances.voir',
                'maintenance.creer',
                'messagerie.utiliser',
                'documents.gerer',
            ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
