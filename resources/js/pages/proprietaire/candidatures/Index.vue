<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';

defineProps<{
    candidatures: {
        data: { id: number; bien: string | null; nom: string | null; statut: string; depose: string | null }[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    statut: string;
    compteurs: Record<string, number>;
    succes: string | null;
}>();

const onglets = [
    { cle: 'deposee', libelle: 'À examiner' },
    { cle: 'infos_demandees', libelle: 'Infos demandées' },
    { cle: 'acceptee', libelle: 'Acceptées' },
    { cle: 'refusee', libelle: 'Refusées' },
    { cle: 'retiree', libelle: 'Retirées' },
];

function dateHeure(valeur: string | null): string {
    return valeur ? new Date(valeur).toLocaleString('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }) : '—';
}
</script>

<template>
    <Head title="Candidatures" />

    <div class="mx-auto w-full max-w-4xl space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold">Candidatures</h1>
            <Link href="/espace-proprietaire/biens" class="text-sm text-muted-foreground hover:underline">← Mes biens</Link>
        </div>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">{{ succes }}</p>

        <nav class="flex flex-wrap gap-2" aria-label="Statut des candidatures">
            <Link v-for="o in onglets" :key="o.cle" :href="`/espace-proprietaire/candidatures?statut=${o.cle}`"
                class="rounded-md border px-3 py-1.5 text-sm" :class="statut === o.cle ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'">
                {{ o.libelle }} ({{ compteurs[o.cle] ?? 0 }})
            </Link>
        </nav>

        <div v-if="candidatures.data.length === 0" class="rounded-lg border border-dashed p-10 text-center text-muted-foreground">
            Aucune candidature dans cette catégorie.
        </div>

        <Link v-for="c in candidatures.data" :key="c.id" :href="`/espace-proprietaire/candidatures/${c.id}`" class="block">
            <Card class="transition hover:shadow-md">
                <CardContent class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div>
                        <p class="font-medium">{{ c.nom ?? 'Candidat' }}</p>
                        <p class="text-sm text-muted-foreground">{{ c.bien }}</p>
                    </div>
                    <div class="text-right">
                        <Badge variant="secondary">{{ onglets.find((o) => o.cle === c.statut)?.libelle ?? c.statut }}</Badge>
                        <p class="mt-1 text-xs text-muted-foreground">{{ dateHeure(c.depose) }}</p>
                    </div>
                </CardContent>
            </Card>
        </Link>

        <nav v-if="candidatures.last_page > 1" class="flex items-center justify-between text-sm" aria-label="Pagination">
            <Link v-if="candidatures.prev_page_url" :href="candidatures.prev_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">← Précédent</Link>
            <span v-else />
            <span class="text-muted-foreground">Page {{ candidatures.current_page }} sur {{ candidatures.last_page }}</span>
            <Link v-if="candidatures.next_page_url" :href="candidatures.next_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">Suivant →</Link>
            <span v-else />
        </nav>
    </div>
</template>
