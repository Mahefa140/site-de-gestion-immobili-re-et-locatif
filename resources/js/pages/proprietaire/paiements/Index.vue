<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';

defineProps<{
    paiements: {
        data: { id: number; bien: string | null; locataire: string | null; montant: number; devise: string; mode: string; date_paiement: string | null; periode: string | null; statut: string }[];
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
    { cle: 'declare', libelle: 'À vérifier' },
    { cle: 'valide', libelle: 'Validés' },
    { cle: 'rejete', libelle: 'Rejetés' },
];

const modes: Record<string, string> = { especes: 'Espèces', virement: 'Virement', mobile_money: 'Mobile money', cheque: 'Chèque', autre: 'Autre' };

function prix(montant: number, devise: string): string {
    return `${new Intl.NumberFormat('fr-FR').format(montant)} ${devise === 'MGA' ? 'Ar' : devise}`;
}

function date(valeur: string | null): string {
    return valeur ? new Date(valeur + 'T00:00:00').toLocaleDateString('fr-FR', { dateStyle: 'medium' }) : '—';
}
</script>

<template>
    <Head title="Paiements" />

    <div class="mx-auto w-full max-w-4xl space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold">Paiements</h1>
            <Link href="/espace-proprietaire/contrats" class="text-sm text-muted-foreground hover:underline">Contrats →</Link>
        </div>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">{{ succes }}</p>

        <nav class="flex flex-wrap gap-2" aria-label="Statut des paiements">
            <Link v-for="o in onglets" :key="o.cle" :href="`/espace-proprietaire/paiements?statut=${o.cle}`"
                class="rounded-md border px-3 py-1.5 text-sm" :class="statut === o.cle ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'">
                {{ o.libelle }} ({{ compteurs[o.cle] ?? 0 }})
            </Link>
        </nav>

        <div v-if="paiements.data.length === 0" class="rounded-lg border border-dashed p-10 text-center text-muted-foreground">
            Aucun paiement dans cette catégorie.
        </div>

        <Link v-for="p in paiements.data" :key="p.id" :href="`/espace-proprietaire/paiements/${p.id}`" class="block">
            <Card class="transition hover:shadow-md">
                <CardContent class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div class="space-y-0.5">
                        <p class="font-medium">{{ p.locataire }}</p>
                        <p class="text-sm text-muted-foreground">{{ p.bien }} · échéance du {{ date(p.periode) }}</p>
                        <p class="text-xs text-muted-foreground">{{ modes[p.mode] ?? p.mode }} · payé le {{ date(p.date_paiement) }}</p>
                    </div>
                    <div class="text-right">
                        <Badge variant="secondary">{{ onglets.find((o) => o.cle === p.statut)?.libelle ?? p.statut }}</Badge>
                        <p class="mt-1 text-sm font-medium">{{ prix(p.montant, p.devise) }}</p>
                    </div>
                </CardContent>
            </Card>
        </Link>

        <nav v-if="paiements.last_page > 1" class="flex items-center justify-between text-sm" aria-label="Pagination">
            <Link v-if="paiements.prev_page_url" :href="paiements.prev_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">← Précédent</Link>
            <span v-else />
            <span class="text-muted-foreground">Page {{ paiements.current_page }} sur {{ paiements.last_page }}</span>
            <Link v-if="paiements.next_page_url" :href="paiements.next_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">Suivant →</Link>
            <span v-else />
        </nav>
    </div>
</template>
