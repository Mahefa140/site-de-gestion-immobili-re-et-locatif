<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

const props = defineProps<{
    contrat: {
        reference: string; statut: string; date_debut: string | null; date_fin: string | null; loyer: number; charges: number;
        depot_garantie: number; devise: string; periodicite: string; jour_echeance: number; preavis_jours: number | null; conditions: string | null;
    };
    bien: { titre: string | null; adresse: string | null; lieu: string };
    proprietaire: { nom: string | null; email: string | null; telephone: string | null };
    echeances: { id: number; periode_debut: string; periode_fin: string; date_limite: string; montant_du: number; montant_paye: number; statut: string }[];
}>();

const libellesContrat: Record<string, string> = { actif: 'En cours', en_preavis: 'Préavis en cours', expire: 'Terminé', resilie: 'Résilié' };
const libellesEcheance: Record<string, string> = { a_payer: 'À payer', partielle: 'Partielle', payee: 'Payée', en_retard: 'En retard', annulee: 'Annulée' };
const periodes: Record<string, string> = { mensuelle: 'par mois', trimestrielle: 'par trimestre', semestrielle: 'par semestre', annuelle: 'par an' };

function prix(montant: number): string {
    return `${new Intl.NumberFormat('fr-FR').format(montant)} ${props.contrat.devise === 'MGA' ? 'Ar' : props.contrat.devise}`;
}

function date(valeur: string | null): string {
    return valeur ? new Date(valeur + 'T00:00:00').toLocaleDateString('fr-FR', { dateStyle: 'long' }) : '—';
}
</script>

<template>
    <Head :title="bien.titre ?? 'Mon logement'" />

    <div class="mx-auto max-w-3xl space-y-6">
        <Link href="/mon-logement" class="text-sm text-muted-foreground hover:underline">← Mon logement</Link>

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold">{{ bien.titre }}</h1>
            <Badge variant="secondary">{{ libellesContrat[contrat.statut] ?? contrat.statut }}</Badge>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <Card>
                <CardContent class="space-y-1 p-4 text-sm">
                    <h2 class="mb-1 font-medium">Le logement</h2>
                    <p v-if="bien.adresse">{{ bien.adresse }}</p>
                    <p class="text-muted-foreground">{{ bien.lieu }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="space-y-1 p-4 text-sm">
                    <h2 class="mb-1 font-medium">Votre propriétaire</h2>
                    <p>{{ proprietaire.nom }}</p>
                    <p class="text-muted-foreground">{{ proprietaire.email }}</p>
                    <p v-if="proprietaire.telephone" class="text-muted-foreground">{{ proprietaire.telephone }}</p>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardContent class="space-y-1 p-4 text-sm">
                <h2 class="mb-1 font-medium">Contrat {{ contrat.reference }}</h2>
                <p>Du {{ date(contrat.date_debut) }} au {{ date(contrat.date_fin) }}</p>
                <p>Loyer : {{ prix(contrat.loyer) }} {{ periodes[contrat.periodicite] }} · Charges : {{ prix(contrat.charges) }}</p>
                <p>Dépôt de garantie : {{ prix(contrat.depot_garantie) }} · À payer le {{ contrat.jour_echeance }}</p>
                <p v-if="contrat.preavis_jours !== null">Préavis : {{ contrat.preavis_jours }} jours</p>
                <p v-if="contrat.conditions" class="whitespace-pre-line border-t pt-2">{{ contrat.conditions }}</p>
            </CardContent>
        </Card>

        <Card>
            <CardContent class="space-y-3 p-4">
                <h2 class="font-medium">Échéances</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs text-muted-foreground">
                            <tr><th class="py-1 pr-3">Période</th><th class="pr-3">À payer avant le</th><th class="pr-3 text-right">Montant</th><th>Statut</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="e in echeances" :key="e.id" class="border-t">
                                <td class="py-1.5 pr-3">{{ date(e.periode_debut) }} → {{ date(e.periode_fin) }}</td>
                                <td class="pr-3">{{ date(e.date_limite) }}</td>
                                <td class="pr-3 text-right">{{ prix(e.montant_du) }}</td>
                                <td>{{ libellesEcheance[e.statut] ?? e.statut }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-muted-foreground">La déclaration des paiements et les quittances arrivent prochainement.</p>
            </CardContent>
        </Card>
    </div>
</template>
