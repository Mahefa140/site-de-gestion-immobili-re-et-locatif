<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';

type Ligne = {
    id: number;
    titre: string;
    statut: string;
    categorie: string | null;
    ville: string | null;
    proprietaire: string | null;
    loyer: number;
    devise: string;
    nb_photos: number;
    soumise_le: string | null;
    image: string | null;
};

defineProps<{
    annonces: {
        data: Ligne[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    statut: string;
    compteurs: Record<string, number>;
    succes: string | null;
}>();

const onglets: { cle: string; libelle: string }[] = [
    { cle: 'en_attente', libelle: 'À valider' },
    { cle: 'publiee', libelle: 'Publiées' },
    { cle: 'refusee', libelle: 'Refusées' },
    { cle: 'suspendue', libelle: 'Suspendues' },
    { cle: 'archivee', libelle: 'Archivées' },
];

function prix(montant: number, devise: string): string {
    return `${new Intl.NumberFormat('fr-FR').format(montant)} ${devise === 'MGA' ? 'Ar' : devise}`;
}

function dateHeure(valeur: string | null): string {
    return valeur ? new Date(valeur).toLocaleString('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }) : '—';
}
</script>

<template>
    <Head title="Modération des annonces" />

    <div class="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
        <h1 class="text-2xl font-semibold">Modération des annonces</h1>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">
            {{ succes }}
        </p>

        <nav class="flex flex-wrap gap-2" aria-label="Statut des annonces">
            <Link
                v-for="onglet in onglets"
                :key="onglet.cle"
                :href="`/administration/annonces?statut=${onglet.cle}`"
                class="rounded-md border px-3 py-1.5 text-sm"
                :class="statut === onglet.cle ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'"
            >
                {{ onglet.libelle }} ({{ compteurs[onglet.cle] ?? 0 }})
            </Link>
        </nav>

        <div v-if="annonces.data.length === 0" class="rounded-lg border border-dashed p-10 text-center text-muted-foreground">
            Aucune annonce dans cette catégorie.
        </div>

        <div v-else class="space-y-3">
            <Link v-for="annonce in annonces.data" :key="annonce.id" :href="`/administration/annonces/${annonce.id}`" class="block">
                <Card class="transition hover:shadow-md">
                    <CardContent class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center">
                        <img
                            v-if="annonce.image"
                            :src="annonce.image"
                            :alt="annonce.titre"
                            class="h-20 w-full rounded-md object-cover sm:w-32"
                            loading="lazy"
                        />
                        <div v-else class="flex h-20 w-full items-center justify-center rounded-md bg-muted text-xs text-muted-foreground sm:w-32">
                            Pas de photo
                        </div>

                        <div class="flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-medium">{{ annonce.titre }}</h2>
                                <Badge v-if="annonce.categorie" variant="secondary">{{ annonce.categorie }}</Badge>
                            </div>
                            <p class="text-sm text-muted-foreground">
                                {{ annonce.ville }} · par {{ annonce.proprietaire ?? '—' }}
                            </p>
                            <p class="text-sm">
                                {{ prix(annonce.loyer, annonce.devise) }} · {{ annonce.nb_photos }}
                                photo{{ annonce.nb_photos > 1 ? 's' : '' }}
                            </p>
                        </div>

                        <p class="text-xs text-muted-foreground">Soumise le {{ dateHeure(annonce.soumise_le) }}</p>
                    </CardContent>
                </Card>
            </Link>
        </div>

        <nav v-if="annonces.last_page > 1" class="flex items-center justify-between text-sm" aria-label="Pagination">
            <Link v-if="annonces.prev_page_url" :href="annonces.prev_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">
                ← Précédent
            </Link>
            <span v-else />
            <span class="text-muted-foreground">Page {{ annonces.current_page }} sur {{ annonces.last_page }}</span>
            <Link v-if="annonces.next_page_url" :href="annonces.next_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">
                Suivant →
            </Link>
            <span v-else />
        </nav>
    </div>
</template>
