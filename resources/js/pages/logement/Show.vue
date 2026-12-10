<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

type Echeance = { id: number; periode_debut: string; periode_fin: string; date_limite: string; montant_du: number; montant_paye: number; statut: string };

const props = defineProps<{
    contrat: {
        reference: string; statut: string; date_debut: string | null; date_fin: string | null; loyer: number; charges: number;
        depot_garantie: number; devise: string; periodicite: string; jour_echeance: number; preavis_jours: number | null; conditions: string | null;
    };
    bien: { titre: string | null; adresse: string | null; lieu: string };
    proprietaire: { nom: string | null; email: string | null; telephone: string | null };
    echeances: Echeance[];
    paiements: { id: number; echeance_id: number | null; montant: number; date_paiement: string | null; mode: string; statut: string; motif_rejet: string | null; quittance_id: number | null }[];
    modes: string[];
    peut_declarer: boolean;
    succes: string | null;
}>();

const libellesContrat: Record<string, string> = { actif: 'En cours', en_preavis: 'Préavis en cours', expire: 'Terminé', resilie: 'Résilié' };
const libellesEcheance: Record<string, string> = { a_payer: 'À payer', partielle: 'Partielle', payee: 'Payée', en_retard: 'En retard', annulee: 'Annulée' };
const libellesPaiement: Record<string, string> = { declare: 'En attente de vérification', valide: 'Validé', rejete: 'Rejeté', rembourse: 'Remboursé' };
const libellesMode: Record<string, string> = { especes: 'Espèces', virement: 'Virement', mobile_money: 'Mobile money', cheque: 'Chèque', autre: 'Autre' };
const periodes: Record<string, string> = { mensuelle: 'par mois', trimestrielle: 'par trimestre', semestrielle: 'par semestre', annuelle: 'par an' };

function prix(montant: number): string {
    return `${new Intl.NumberFormat('fr-FR').format(montant)} ${props.contrat.devise === 'MGA' ? 'Ar' : props.contrat.devise}`;
}

function date(valeur: string | null): string {
    return valeur ? new Date(valeur + 'T00:00:00').toLocaleDateString('fr-FR', { dateStyle: 'long' }) : '—';
}

function aujourdhui(): string {
    return new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
}

// ---- Déclaration d'un paiement
const choisie = ref<Echeance | null>(null);
const champFichier = ref<HTMLInputElement | null>(null);

const form = useForm({
    montant: '' as number | string,
    date_paiement: aujourdhui(),
    mode: 'mobile_money',
    reference: '',
    notes: '',
    justificatif: null as File | null,
});

const peutPayer = (e: Echeance) => props.peut_declarer && !['payee', 'annulee'].includes(e.statut);
const reste = (e: Echeance) => Math.round((e.montant_du - e.montant_paye) * 100) / 100;

function declarer(e: Echeance) {
    choisie.value = e;
    form.reset();
    form.clearErrors();
    form.montant = reste(e);
    form.date_paiement = aujourdhui();
}

function choisirFichier(evenement: Event) {
    form.justificatif = (evenement.target as HTMLInputElement).files?.[0] ?? null;
}

function envoyer() {
    if (!choisie.value) {
        return;
    }
    form.post(`/mon-logement/echeances/${choisie.value.id}/paiement`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            choisie.value = null;
            form.reset();
            if (champFichier.value) {
                champFichier.value.value = '';
            }
        },
    });
}

const erreursFormulaire = computed(() => Object.values(form.errors));
const champ = 'h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Head :title="bien.titre ?? 'Mon logement'" />

    <div class="mx-auto max-w-3xl space-y-6">
        <Link href="/mon-logement" class="text-sm text-muted-foreground hover:underline">← Mon logement</Link>

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold">{{ bien.titre }}</h1>
            <Badge variant="secondary">{{ libellesContrat[contrat.statut] ?? contrat.statut }}</Badge>
        </div>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">{{ succes }}</p>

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
                            <tr><th class="py-1 pr-3">Période</th><th class="pr-3">À payer avant le</th><th class="pr-3 text-right">Reste dû</th><th class="pr-3">Statut</th><th /></tr>
                        </thead>
                        <tbody>
                            <tr v-for="e in echeances" :key="e.id" class="border-t">
                                <td class="py-1.5 pr-3">{{ date(e.periode_debut) }} → {{ date(e.periode_fin) }}</td>
                                <td class="pr-3">{{ date(e.date_limite) }}</td>
                                <td class="pr-3 text-right">{{ prix(Math.max(reste(e), 0)) }}</td>
                                <td class="pr-3">{{ libellesEcheance[e.statut] ?? e.statut }}</td>
                                <td class="text-right">
                                    <button v-if="peutPayer(e)" type="button" class="text-xs underline" @click="declarer(e)">Déclarer un paiement</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <!-- Déclaration d'un paiement -->
        <Card v-if="choisie">
            <CardContent class="space-y-4 p-4">
                <h2 class="font-medium">Déclarer un paiement — échéance du {{ date(choisie.periode_debut) }}</h2>
                <p class="text-xs text-muted-foreground">
                    Votre paiement sera pris en compte après vérification par le propriétaire. Reste dû : {{ prix(reste(choisie)) }}.
                </p>
                <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="envoyer">
                    <div>
                        <label for="montant" class="mb-1 block text-sm">Montant payé *</label>
                        <input id="montant" v-model="form.montant" type="number" min="0.01" step="0.01" :class="champ" />
                    </div>
                    <div>
                        <label for="date" class="mb-1 block text-sm">Date du paiement *</label>
                        <input id="date" v-model="form.date_paiement" type="date" :max="aujourdhui()" :class="champ" />
                    </div>
                    <div>
                        <label for="mode" class="mb-1 block text-sm">Mode de paiement *</label>
                        <select id="mode" v-model="form.mode" :class="champ">
                            <option v-for="m in modes" :key="m" :value="m">{{ libellesMode[m] ?? m }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="reference" class="mb-1 block text-sm">Référence de la transaction</label>
                        <input id="reference" v-model="form.reference" type="text" maxlength="150" :class="champ" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="justificatif" class="mb-1 block text-sm">
                            Justificatif {{ form.mode === 'especes' ? '(facultatif)' : '*' }} — PDF, JPG ou PNG, 5 Mo max
                        </label>
                        <input id="justificatif" ref="champFichier" type="file" accept="application/pdf,image/jpeg,image/png" class="text-sm" @change="choisirFichier" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="notes" class="mb-1 block text-sm">Note</label>
                        <input id="notes" v-model="form.notes" type="text" maxlength="500" :class="champ" />
                    </div>
                    <p v-for="message in erreursFormulaire" :key="message" class="text-sm text-destructive sm:col-span-2" role="alert">{{ message }}</p>
                    <div class="flex gap-3 sm:col-span-2">
                        <Button type="submit" :disabled="form.processing">Envoyer</Button>
                        <Button type="button" variant="outline" @click="choisie = null">Annuler</Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <Card>
            <CardContent class="space-y-3 p-4">
                <h2 class="font-medium">Mes paiements</h2>
                <p v-if="paiements.length === 0" class="text-sm text-muted-foreground">Aucun paiement enregistré.</p>
                <ul v-else class="space-y-2 text-sm">
                    <li v-for="p in paiements" :key="p.id" class="flex flex-wrap items-center justify-between gap-2 border-t pt-2 first:border-t-0 first:pt-0">
                        <span>
                            {{ prix(p.montant) }} · {{ libellesMode[p.mode] ?? p.mode }} · {{ date(p.date_paiement) }}
                        </span>
                        <span class="flex items-center gap-3">
                            <Badge variant="secondary">{{ libellesPaiement[p.statut] ?? p.statut }}</Badge>
                            <Link v-if="p.quittance_id" :href="`/quittances/${p.quittance_id}`" class="text-xs underline">Quittance</Link>
                        </span>
                        <span v-if="p.motif_rejet" class="w-full text-xs text-destructive">Motif du rejet : {{ p.motif_rejet }}</span>
                    </li>
                </ul>
            </CardContent>
        </Card>
    </div>
</template>
