<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

const props = defineProps<{
    contrat: {
        id: number; reference: string; statut: string; date_debut: string | null; date_fin: string | null;
        date_resiliation: string | null; motif_resiliation: string | null; loyer: number; charges: number;
        depot_garantie: number; devise: string; periodicite: string; jour_echeance: number; preavis_jours: number | null;
        conditions: string | null;
    };
    bien: { titre: string | null };
    locataire: { nom: string | null; email: string | null; telephone: string | null };
    echeances: { id: number; periode_debut: string; periode_fin: string; date_limite: string; montant_du: number; montant_paye: number; statut: string }[];
    succes: string | null;
}>();

const page = usePage();
const erreurs = computed(() => ((page.props as any).errors ?? {}) as Record<string, string>);

const base = `/espace-proprietaire/contrats/${props.contrat.id}`;
const dateFin = ref('');
const motif = ref('');

function activer() {
    if (confirm('Activer ce contrat ? Le bien passera en « loué » et les échéances seront générées.')) {
        router.post(`${base}/activer`, {}, { preserveScroll: true });
    }
}

function annuler() {
    if (confirm('Annuler ce brouillon ?')) {
        router.post(`${base}/annuler`);
    }
}

function preavis() {
    router.post(`${base}/preavis`, { date_fin: dateFin.value }, { preserveScroll: true });
}

function resilier() {
    if (confirm('Résilier ce contrat maintenant ? Le bien redeviendra disponible.')) {
        router.post(`${base}/resilier`, { motif: motif.value }, { preserveScroll: true });
    }
}

const libellesContrat: Record<string, string> = {
    brouillon: 'Brouillon', actif: 'Actif', en_preavis: 'En préavis', expire: 'Expiré', resilie: 'Résilié', annule: 'Annulé',
};
const libellesEcheance: Record<string, string> = {
    a_payer: 'À payer', partielle: 'Partielle', payee: 'Payée', en_retard: 'En retard', annulee: 'Annulée',
};
const periodes: Record<string, string> = {
    mensuelle: 'par mois', trimestrielle: 'par trimestre', semestrielle: 'par semestre', annuelle: 'par an',
};

function prix(montant: number): string {
    return `${new Intl.NumberFormat('fr-FR').format(montant)} ${props.contrat.devise === 'MGA' ? 'Ar' : props.contrat.devise}`;
}

function date(valeur: string | null): string {
    return valeur ? new Date(valeur + 'T00:00:00').toLocaleDateString('fr-FR', { dateStyle: 'long' }) : '—';
}

const champ = 'h-9 rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <Head :title="`Contrat ${contrat.reference}`" />

    <div class="mx-auto w-full max-w-4xl space-y-6 p-4 md:p-6">
        <Link href="/espace-proprietaire/contrats" class="text-sm text-muted-foreground hover:underline">← Contrats</Link>

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold">{{ bien.titre }}</h1>
            <Badge variant="secondary">{{ libellesContrat[contrat.statut] ?? contrat.statut }}</Badge>
        </div>
        <p class="text-sm text-muted-foreground">Contrat {{ contrat.reference }}</p>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">{{ succes }}</p>
        <p v-if="erreurs.contrat" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">{{ erreurs.contrat }}</p>
        <p v-if="erreurs.date_fin" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">{{ erreurs.date_fin }}</p>
        <p v-if="erreurs.motif" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">{{ erreurs.motif }}</p>

        <div class="grid gap-6 md:grid-cols-2">
            <Card>
                <CardContent class="space-y-1 p-4 text-sm">
                    <h2 class="mb-1 font-medium">Locataire</h2>
                    <p>{{ locataire.nom }}</p>
                    <p class="text-muted-foreground">{{ locataire.email }}</p>
                    <p v-if="locataire.telephone" class="text-muted-foreground">{{ locataire.telephone }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="space-y-1 p-4 text-sm">
                    <h2 class="mb-1 font-medium">Conditions</h2>
                    <p>Du {{ date(contrat.date_debut) }} au {{ date(contrat.date_fin) }}</p>
                    <p>Loyer : {{ prix(contrat.loyer) }} {{ periodes[contrat.periodicite] }}</p>
                    <p>Charges : {{ prix(contrat.charges) }} · Dépôt : {{ prix(contrat.depot_garantie) }}</p>
                    <p>Échéance le {{ contrat.jour_echeance }} · Préavis : {{ contrat.preavis_jours ?? '—' }} jours</p>
                    <p v-if="contrat.date_resiliation">Résilié le {{ date(contrat.date_resiliation) }} : {{ contrat.motif_resiliation }}</p>
                </CardContent>
            </Card>
        </div>

        <Card v-if="contrat.conditions">
            <CardContent class="p-4 text-sm">
                <h2 class="mb-1 font-medium">Conditions particulières</h2>
                <p class="whitespace-pre-line">{{ contrat.conditions }}</p>
            </CardContent>
        </Card>

        <!-- Actions selon le statut (le serveur recontrôle chaque transition) -->
        <Card v-if="contrat.statut === 'brouillon'">
            <CardContent class="flex flex-wrap gap-3 p-4">
                <Button type="button" @click="activer">Activer le contrat</Button>
                <Button as-child variant="outline"><Link :href="`${base}/modifier`">Modifier</Link></Button>
                <Button type="button" variant="outline" @click="annuler">Annuler le brouillon</Button>
            </CardContent>
        </Card>

        <Card v-if="contrat.statut === 'actif'">
            <CardContent class="space-y-3 p-4">
                <h2 class="font-medium">Donner un préavis</h2>
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="dateFin" class="mb-1 block text-xs text-muted-foreground">Date de fin du contrat</label>
                        <input id="dateFin" v-model="dateFin" type="date" :class="champ" />
                    </div>
                    <Button type="button" variant="outline" @click="preavis">Enregistrer le préavis</Button>
                </div>
            </CardContent>
        </Card>

        <Card v-if="['actif', 'en_preavis'].includes(contrat.statut)">
            <CardContent class="space-y-3 p-4">
                <h2 class="font-medium">Résilier le contrat</h2>
                <input v-model="motif" type="text" maxlength="1000" placeholder="Motif (obligatoire)" :class="[champ, 'w-full']" aria-label="Motif de résiliation" />
                <Button type="button" variant="outline" @click="resilier">Résilier maintenant</Button>
            </CardContent>
        </Card>

        <Card>
            <CardContent class="space-y-3 p-4">
                <h2 class="font-medium">Échéances ({{ echeances.length }})</h2>
                <p v-if="echeances.length === 0" class="text-sm text-muted-foreground">Les échéances sont générées à l'activation du contrat.</p>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs text-muted-foreground">
                            <tr><th class="py-1 pr-3">Période</th><th class="pr-3">À payer avant le</th><th class="pr-3 text-right">Montant</th><th class="pr-3 text-right">Payé</th><th>Statut</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="e in echeances" :key="e.id" class="border-t">
                                <td class="py-1.5 pr-3">{{ date(e.periode_debut) }} → {{ date(e.periode_fin) }}</td>
                                <td class="pr-3">{{ date(e.date_limite) }}</td>
                                <td class="pr-3 text-right">{{ prix(e.montant_du) }}</td>
                                <td class="pr-3 text-right">{{ prix(e.montant_paye) }}</td>
                                <td>{{ libellesEcheance[e.statut] ?? e.statut }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
