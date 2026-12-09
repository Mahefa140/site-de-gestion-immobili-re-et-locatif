<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

defineProps<{
    contrats: { id: number; reference: string; bien: string | null; lieu: string; loyer: number; devise: string; date_debut: string | null; date_fin: string | null; statut: string }[];
}>();

const libelles: Record<string, string> = { actif: 'En cours', en_preavis: 'Préavis en cours', expire: 'Terminé', resilie: 'Résilié' };

function prix(montant: number, devise: string): string {
    return `${new Intl.NumberFormat('fr-FR').format(montant)} ${devise === 'MGA' ? 'Ar' : devise}`;
}

function date(valeur: string | null): string {
    return valeur ? new Date(valeur + 'T00:00:00').toLocaleDateString('fr-FR', { dateStyle: 'medium' }) : '—';
}
</script>

<template>
    <Head title="Mon logement" />

    <div class="mx-auto max-w-3xl space-y-6">
        <h1 class="text-2xl font-semibold">Mon logement</h1>

        <div v-if="contrats.length === 0" class="rounded-lg border border-dashed p-10 text-center text-muted-foreground">
            Vous n'avez aucun contrat de location.
            <Link href="/mes-candidatures" class="mt-2 block underline">Voir mes candidatures</Link>
        </div>

        <Link v-for="c in contrats" :key="c.id" :href="`/mon-logement/${c.id}`" class="block">
            <Card class="transition hover:shadow-md">
                <CardContent class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div class="space-y-0.5">
                        <p class="font-medium">{{ c.bien }}</p>
                        <p class="text-sm text-muted-foreground">{{ c.lieu }}</p>
                        <p class="text-xs text-muted-foreground">Du {{ date(c.date_debut) }} au {{ date(c.date_fin) }} · {{ c.reference }}</p>
                    </div>
                    <div class="text-right">
                        <Badge variant="secondary">{{ libelles[c.statut] ?? c.statut }}</Badge>
                        <p class="mt-1 text-sm font-medium">{{ prix(c.loyer, c.devise) }}</p>
                    </div>
                </CardContent>
            </Card>
        </Link>
    </div>
</template>
