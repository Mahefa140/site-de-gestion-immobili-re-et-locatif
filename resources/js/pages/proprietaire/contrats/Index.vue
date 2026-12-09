<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';

defineProps<{
    contrats: {
        data: { id: number; reference: string; bien: string | null; locataire: string | null; loyer: number; devise: string; date_debut: string | null; date_fin: string | null; statut: string }[];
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
    { cle: 'actif', libelle: 'Actifs' },
    { cle: 'brouillon', libelle: 'Brouillons' },
    { cle: 'en_preavis', libelle: 'En préavis' },
    { cle: 'expire', libelle: 'Expirés' },
    { cle: 'resilie', libelle: 'Résiliés' },
    { cle: 'annule', libelle: 'Annulés' },
];

function prix(montant: number, devise: string): string {
    return `${new Intl.NumberFormat('fr-FR').format(montant)} ${devise === 'MGA' ? 'Ar' : devise}`;
}

function date(valeur: string | null): string {
    return valeur ? new Date(valeur + 'T00:00:00').toLocaleDateString('fr-FR', { dateStyle: 'medium' }) : '—';
}
</script>

<template>
    <Head title="Contrats de location" />

    <div class="mx-auto w-full max-w-4xl space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold">Contrats de location</h1>
            <Link href="/espace-proprietaire/candidatures?statut=acceptee" class="text-sm text-muted-foreground hover:underline">
                Candidatures acceptées →
            </Link>
        </div>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">{{ succes }}</p>

        <nav class="flex flex-wrap gap-2" aria-label="Statut des contrats">
            <Link v-for="o in onglets" :key="o.cle" :href="`/espace-proprietaire/contrats?statut=${o.cle}`"
                class="rounded-md border px-3 py-1.5 text-sm" :class="statut === o.cle ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'">
                {{ o.libelle }} ({{ compteurs[o.cle] ?? 0 }})
            </Link>
        </nav>

        <div v-if="contrats.data.length === 0" class="rounded-lg border border-dashed p-10 text-center text-muted-foreground">
            Aucun contrat dans cette catégorie. Un contrat se crée depuis une candidature acceptée.
        </div>

        <Link v-for="c in contrats.data" :key="c.id" :href="`/espace-proprietaire/contrats/${c.id}`" class="block">
            <Card class="transition hover:shadow-md">
                <CardContent class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div class="space-y-0.5">
                        <p class="font-medium">{{ c.bien }}</p>
                        <p class="text-sm text-muted-foreground">{{ c.locataire }} · {{ c.reference }}</p>
                        <p class="text-xs text-muted-foreground">Du {{ date(c.date_debut) }} au {{ date(c.date_fin) }}</p>
                    </div>
                    <div class="text-right">
                        <Badge variant="secondary">{{ onglets.find((o) => o.cle === c.statut)?.libelle ?? c.statut }}</Badge>
                        <p class="mt-1 text-sm font-medium">{{ prix(c.loyer, c.devise) }}</p>
                    </div>
                </CardContent>
            </Card>
        </Link>

        <nav v-if="contrats.last_page > 1" class="flex items-center justify-between text-sm" aria-label="Pagination">
            <Link v-if="contrats.prev_page_url" :href="contrats.prev_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">← Précédent</Link>
            <span v-else />
            <span class="text-muted-foreground">Page {{ contrats.current_page }} sur {{ contrats.last_page }}</span>
            <Link v-if="contrats.next_page_url" :href="contrats.next_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">Suivant →</Link>
            <span v-else />
        </nav>
    </div>
</template>
