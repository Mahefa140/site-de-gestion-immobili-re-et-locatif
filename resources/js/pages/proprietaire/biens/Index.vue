<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

type BienLigne = {
    id: number;
    titre: string;
    categorie: string | null;
    ville: string | null;
    quartier: string | null;
    loyer: number;
    devise: string;
    statut: string;
    annonce_statut: string | null;
    nb_photos: number;
    image: string | null;
};

const props = defineProps<{
    biens: {
        data: BienLigne[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    statut: string | null;
    succes: string | null;
}>();

const page = usePage();
const erreurs = computed(() => ((page.props as any).errors ?? {}) as Record<string, string>);

const libellesBien: Record<string, string> = {
    disponible: 'Disponible',
    loue: 'Loué',
    en_preavis: 'En préavis',
    inactif: 'Inactif',
    archive: 'Archivé',
};

const libellesAnnonce: Record<string, string> = {
    brouillon: 'Annonce : brouillon',
    en_attente: 'Annonce : en attente de validation',
    approuvee: 'Annonce : approuvée',
    refusee: 'Annonce : refusée',
    publiee: 'Annonce : publiée',
    suspendue: 'Annonce : suspendue',
    archivee: 'Annonce : archivée',
};

function prix(montant: number, devise: string): string {
    return `${new Intl.NumberFormat('fr-FR').format(montant)} ${devise === 'MGA' ? 'Ar' : devise}`;
}

function filtrer(valeur: string) {
    router.get('/espace-proprietaire/biens', valeur ? { statut: valeur } : {}, { preserveState: true });
}

function archiver(bien: BienLigne) {
    if (!confirm(`Archiver « ${bien.titre} » ? Son annonce sera retirée du catalogue.`)) {
        return;
    }
    router.delete(`/espace-proprietaire/biens/${bien.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Mes biens" />

    <div class="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 flex gap-2">
            <h1 class="text-2xl font-semibold">Mes biens</h1>
            <Button as-child>
                <Link href="/espace-proprietaire/biens/creer">Ajouter un bien</Link>
            </Button>
            <Button as-child variant="outline">
    <Link href="/espace-proprietaire/visites">Demandes de visite</Link>
</Button>
        </div>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">
            {{ succes }}
        </p>
        <p v-if="erreurs.archive" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">
            {{ erreurs.archive }}
        </p>

        <div class="flex items-center gap-3 text-sm">
            <label for="filtre-statut" class="text-muted-foreground">Statut du bien</label>
            <select
                id="filtre-statut"
                :value="statut ?? ''"
                class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                @change="filtrer(($event.target as HTMLSelectElement).value)"
            >
                <option value="">Tous</option>
                <option v-for="(libelle, cle) in libellesBien" :key="cle" :value="cle">{{ libelle }}</option>
            </select>
            <span class="text-muted-foreground">{{ biens.total }} bien{{ biens.total > 1 ? 's' : '' }}</span>
        </div>

        <div v-if="biens.data.length === 0" class="rounded-lg border border-dashed p-10 text-center text-muted-foreground">
            Vous n'avez pas encore de bien. Cliquez sur « Ajouter un bien » pour commencer.
        </div>

        <div v-else class="space-y-3">
            <Card v-for="bien in biens.data" :key="bien.id">
                <CardContent class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center">
                    <img
                        v-if="bien.image"
                        :src="bien.image"
                        :alt="bien.titre"
                        class="h-24 w-full rounded-md object-cover sm:w-36"
                        loading="lazy"
                    />
                    <div v-else class="flex h-24 w-full items-center justify-center rounded-md bg-muted text-xs text-muted-foreground sm:w-36">
                        Pas de photo
                    </div>

                    <div class="flex-1 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-medium">{{ bien.titre }}</h2>
                            <Badge variant="secondary">{{ libellesBien[bien.statut] ?? bien.statut }}</Badge>
                            <Badge v-if="bien.annonce_statut" variant="outline">
                                {{ libellesAnnonce[bien.annonce_statut] ?? bien.annonce_statut }}
                            </Badge>
                        </div>
                        <p class="text-sm text-muted-foreground">
                            {{ [bien.categorie, bien.quartier, bien.ville].filter(Boolean).join(' · ') }}
                        </p>
                        <p class="text-sm">
                            {{ prix(bien.loyer, bien.devise) }} · {{ bien.nb_photos }} photo{{ bien.nb_photos > 1 ? 's' : '' }}
                        </p>
                    </div>

                    <div class="flex gap-2">
                        <Button as-child variant="outline" size="sm">
                            <Link :href="`/espace-proprietaire/biens/${bien.id}/modifier`">Modifier</Link>
                        </Button>
                        <Button
                            v-if="bien.statut !== 'archive'"
                            variant="outline"
                            size="sm"
                            type="button"
                            @click="archiver(bien)"
                        >
                            Archiver
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>

        <nav v-if="biens.last_page > 1" class="flex items-center justify-between text-sm" aria-label="Pagination">
            <Link v-if="biens.prev_page_url" :href="biens.prev_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">
                ← Précédent
            </Link>
            <span v-else />
            <span class="text-muted-foreground">Page {{ biens.current_page }} sur {{ biens.last_page }}</span>
            <Link v-if="biens.next_page_url" :href="biens.next_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">
                Suivant →
            </Link>
            <span v-else />
        </nav>
    </div>
</template>
