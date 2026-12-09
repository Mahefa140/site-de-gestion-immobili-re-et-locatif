<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

type Ligne = {
    id: number;
    nom: string;
    email: string;
    telephone: string | null;
    statut: string;
    roles: string[];
    demande: boolean;
    cree_le: string | null;
};

const props = defineProps<{
    utilisateurs: {
        data: Ligne[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filtres: Record<string, string | undefined>;
    demandes: number;
    moi: number;
    succes: string | null;
}>();

const page = usePage();
const erreurs = computed(() => ((page.props as any).errors ?? {}) as Record<string, string>);

const filtre = reactive({
    q: props.filtres.q ?? '',
    role: props.filtres.role ?? '',
    statut: props.filtres.statut ?? '',
});

function filtrer() {
    const donnees = Object.fromEntries(Object.entries(filtre).filter(([, v]) => v !== ''));
    router.get('/administration/utilisateurs', donnees, { preserveState: true });
}

// Rôles en cours de modification, par compte (réinitialisés quand les données changent)
const rolesEdition = reactive<Record<number, string[]>>({});
watch(
    () => props.utilisateurs.data,
    (lignes) => {
        for (const ligne of lignes) {
            rolesEdition[ligne.id] = [...ligne.roles];
        }
    },
    { immediate: true },
);

const rolesDisponibles = [
    { cle: 'admin', libelle: 'Administrateur' },
    { cle: 'proprietaire', libelle: 'Propriétaire' },
    { cle: 'locataire', libelle: 'Locataire' },
];

const libellesStatut: Record<string, string> = { actif: 'Actif', en_attente: 'En attente', suspendu: 'Suspendu' };

function action(ligne: Ligne, nom: string) {
    router.post(`/administration/utilisateurs/${ligne.id}/${nom}`, {}, { preserveScroll: true });
}

function suspendre(ligne: Ligne) {
    if (confirm(`Suspendre le compte de ${ligne.nom} ? La personne sera déconnectée.`)) {
        action(ligne, 'suspendre');
    }
}

function enregistrerRoles(ligne: Ligne) {
    router.put(`/administration/utilisateurs/${ligne.id}/roles`, { roles: rolesEdition[ligne.id] ?? [] }, { preserveScroll: true });
}

const champ = 'h-9 rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Head title="Gestion des utilisateurs" />

    <div class="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
        <h1 class="text-2xl font-semibold">Gestion des utilisateurs</h1>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">{{ succes }}</p>
        <p v-if="erreurs.utilisateur" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">{{ erreurs.utilisateur }}</p>
        <p v-if="erreurs.roles" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">{{ erreurs.roles }}</p>

        <div class="flex flex-wrap items-center gap-3">
            <Link
                href="/administration/utilisateurs?role=demande"
                class="rounded-md border px-3 py-1.5 text-sm hover:bg-muted"
                :class="filtres.role === 'demande' ? 'bg-primary text-primary-foreground hover:bg-primary' : ''"
            >
                Demandes propriétaire ({{ demandes }})
            </Link>
            <Link href="/administration/utilisateurs" class="text-sm text-muted-foreground hover:underline">Tous les comptes</Link>
        </div>

        <form class="flex flex-wrap items-end gap-3" @submit.prevent="filtrer">
            <input v-model="filtre.q" type="search" placeholder="Nom ou e-mail" maxlength="100" :class="champ" aria-label="Recherche" />
            <select v-model="filtre.role" :class="champ" aria-label="Rôle">
                <option value="">Tous les rôles</option>
                <option value="admin">Administrateur</option>
                <option value="proprietaire">Propriétaire</option>
                <option value="locataire">Locataire</option>
                <option value="aucun">Sans rôle</option>
                <option value="demande">Demande propriétaire</option>
            </select>
            <select v-model="filtre.statut" :class="champ" aria-label="Statut">
                <option value="">Tous les statuts</option>
                <option value="actif">Actif</option>
                <option value="en_attente">En attente</option>
                <option value="suspendu">Suspendu</option>
            </select>
            <Button type="submit" variant="outline">Filtrer</Button>
        </form>

        <p class="text-sm text-muted-foreground">{{ utilisateurs.total }} compte{{ utilisateurs.total > 1 ? 's' : '' }}</p>

        <div v-if="utilisateurs.data.length === 0" class="rounded-lg border border-dashed p-10 text-center text-muted-foreground">
            Aucun compte ne correspond.
        </div>

        <Card v-for="ligne in utilisateurs.data" :key="ligne.id">
            <CardContent class="space-y-3 p-4">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-medium">{{ ligne.nom }}</h2>
                    <span v-if="ligne.id === moi" class="text-xs text-muted-foreground">(vous)</span>
                    <Badge :variant="ligne.statut === 'suspendu' ? 'destructive' : 'secondary'">{{ libellesStatut[ligne.statut] ?? ligne.statut }}</Badge>
                    <Badge v-if="ligne.demande" variant="outline">Demande propriétaire</Badge>
                </div>
                <p class="text-sm text-muted-foreground">
                    {{ ligne.email }}<span v-if="ligne.telephone"> · {{ ligne.telephone }}</span>
                </p>

                <div v-if="ligne.id !== moi" class="space-y-3 border-t pt-3">
                    <div class="flex flex-wrap items-center gap-4">
                        <label v-for="role in rolesDisponibles" :key="role.cle" class="flex items-center gap-2 text-sm">
                            <input v-model="rolesEdition[ligne.id]" type="checkbox" :value="role.cle" class="size-4" />
                            {{ role.libelle }}
                        </label>
                        <Button type="button" variant="outline" size="sm" @click="enregistrerRoles(ligne)">Enregistrer les rôles</Button>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <template v-if="ligne.demande">
                            <Button type="button" size="sm" @click="action(ligne, 'valider-proprietaire')">Valider comme propriétaire</Button>
                            <Button type="button" variant="outline" size="sm" @click="action(ligne, 'refuser-proprietaire')">Refuser la demande</Button>
                        </template>
                        <Button v-if="ligne.statut !== 'suspendu'" type="button" variant="outline" size="sm" @click="suspendre(ligne)">Suspendre</Button>
                        <Button v-else type="button" size="sm" @click="action(ligne, 'reactiver')">Réactiver</Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <nav v-if="utilisateurs.last_page > 1" class="flex items-center justify-between text-sm" aria-label="Pagination">
            <Link v-if="utilisateurs.prev_page_url" :href="utilisateurs.prev_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">← Précédent</Link>
            <span v-else />
            <span class="text-muted-foreground">Page {{ utilisateurs.current_page }} sur {{ utilisateurs.last_page }}</span>
            <Link v-if="utilisateurs.next_page_url" :href="utilisateurs.next_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">Suivant →</Link>
            <span v-else />
        </nav>
    </div>
</template>
