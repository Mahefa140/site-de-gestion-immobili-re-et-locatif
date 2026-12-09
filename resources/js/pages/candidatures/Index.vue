<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

defineProps<{
    candidatures: {
        data: { id: number; bien: string | null; slug: string | null; statut: string; depose: string | null }[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    succes: string | null;
}>();

const libelles: Record<string, string> = {
    deposee: 'En cours d\'examen',
    infos_demandees: 'Informations demandées',
    acceptee: 'Acceptée',
    refusee: 'Refusée',
    retiree: 'Retirée',
};

function date(valeur: string | null): string {
    return valeur ? new Date(valeur).toLocaleDateString('fr-FR', { dateStyle: 'long' }) : '—';
}
</script>

<template>
    <Head title="Mes candidatures" />

    <div class="mx-auto max-w-3xl space-y-6">
        <h1 class="text-2xl font-semibold">Mes candidatures</h1>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">{{ succes }}</p>

        <div v-if="candidatures.data.length === 0" class="rounded-lg border border-dashed p-10 text-center text-muted-foreground">
            Vous n'avez pas encore déposé de candidature.
            <Link href="/biens" class="mt-2 block underline">Parcourir les biens à louer</Link>
        </div>

        <Link v-for="c in candidatures.data" :key="c.id" :href="`/mes-candidatures/${c.id}`" class="block">
            <Card class="transition hover:shadow-md">
                <CardContent class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div>
                        <p class="font-medium">{{ c.bien ?? 'Bien indisponible' }}</p>
                        <p class="text-xs text-muted-foreground">Déposée le {{ date(c.depose) }}</p>
                    </div>
                    <Badge variant="secondary">{{ libelles[c.statut] ?? c.statut }}</Badge>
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
