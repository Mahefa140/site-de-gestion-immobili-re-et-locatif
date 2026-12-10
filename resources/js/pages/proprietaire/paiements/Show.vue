<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

const props = defineProps<{
    paiement: {
        id: number; statut: string; montant: number; devise: string; mode: string; reference: string | null; notes: string | null;
        date_paiement: string | null; motif_rejet: string | null; valide_le: string | null; justificatif: string | null; quittance_id: number | null;
    };
    bien: string | null;
    locataire: string | null;
    echeance: { periode_debut: string; periode_fin: string; montant_du: number; reste: number } | null;
    contrat_id: number;
    succes: string | null;
}>();

const page = usePage();
const erreurs = computed(() => ((page.props as any).errors ?? {}) as Record<string, string>);
const motif = ref('');

function valider() {
    if (confirm('Confirmer que vous avez bien reçu ce paiement ? La quittance sera émise.')) {
        router.post(`/espace-proprietaire/paiements/${props.paiement.id}/valider`, {}, { preserveScroll: true });
    }
}

function rejeter() {
    router.post(`/espace-proprietaire/paiements/${props.paiement.id}/rejeter`, { motif: motif.value }, { preserveScroll: true });
}

const libelles: Record<string, string> = { declare: 'À vérifier', valide: 'Validé', rejete: 'Rejeté', rembourse: 'Remboursé' };
const modes: Record<string, string> = { especes: 'Espèces', virement: 'Virement', mobile_money: 'Mobile money', cheque: 'Chèque', autre: 'Autre' };

function prix(montant: number): string {
    return `${new Intl.NumberFormat('fr-FR').format(montant)} ${props.paiement.devise === 'MGA' ? 'Ar' : props.paiement.devise}`;
}

function date(valeur: string | null): string {
    return valeur ? new Date(valeur + 'T00:00:00').toLocaleDateString('fr-FR', { dateStyle: 'long' }) : '—';
}
</script>

<template>
    <Head title="Paiement" />

    <div class="mx-auto w-full max-w-2xl space-y-6 p-4 md:p-6">
        <Link href="/espace-proprietaire/paiements" class="text-sm text-muted-foreground hover:underline">← Paiements</Link>

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold">{{ prix(paiement.montant) }}</h1>
            <Badge variant="secondary">{{ libelles[paiement.statut] ?? paiement.statut }}</Badge>
        </div>
        <p class="text-sm text-muted-foreground">{{ locataire }} · {{ bien }}</p>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">{{ succes }}</p>
        <p v-if="erreurs.paiement" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">{{ erreurs.paiement }}</p>
        <p v-if="erreurs.motif" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">{{ erreurs.motif }}</p>

        <Card>
            <CardContent class="space-y-1 p-4 text-sm">
                <p><span class="text-muted-foreground">Mode :</span> {{ modes[paiement.mode] ?? paiement.mode }}</p>
                <p><span class="text-muted-foreground">Date du paiement :</span> {{ date(paiement.date_paiement) }}</p>
                <p v-if="paiement.reference"><span class="text-muted-foreground">Référence :</span> {{ paiement.reference }}</p>
                <p v-if="paiement.notes" class="whitespace-pre-line"><span class="text-muted-foreground">Note :</span> {{ paiement.notes }}</p>
                <p v-if="echeance" class="border-t pt-2">
                    <span class="text-muted-foreground">Échéance :</span> du {{ date(echeance.periode_debut) }} au {{ date(echeance.periode_fin) }} ·
                    dû {{ prix(echeance.montant_du) }} · reste {{ prix(echeance.reste) }}
                </p>
                <p v-if="paiement.justificatif" class="border-t pt-2">
                    <a :href="paiement.justificatif" class="underline">Ouvrir le justificatif</a>
                </p>
                <p v-else-if="paiement.statut === 'declare'" class="border-t pt-2 text-muted-foreground">Aucun justificatif joint.</p>
                <p v-if="paiement.motif_rejet" class="border-t pt-2"><span class="text-muted-foreground">Motif du rejet :</span> {{ paiement.motif_rejet }}</p>
                <p v-if="paiement.quittance_id" class="border-t pt-2">
                    <Link :href="`/quittances/${paiement.quittance_id}`" class="underline">Voir la quittance</Link>
                </p>
            </CardContent>
        </Card>

        <Card v-if="paiement.statut === 'declare'">
            <CardContent class="space-y-3 p-4">
                <h2 class="font-medium">Décision</h2>
                <p class="text-xs text-muted-foreground">
                    Validez uniquement si l'argent est réellement arrivé : le solde de l'échéance sera mis à jour et la quittance émise.
                </p>
                <Button type="button" @click="valider">Valider le paiement</Button>
                <div class="space-y-2 border-t pt-3">
                    <label for="motif" class="block text-sm text-muted-foreground">Rejeter : motif (obligatoire, visible du locataire)</label>
                    <input id="motif" v-model="motif" type="text" maxlength="500" class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm" />
                    <Button type="button" variant="outline" @click="rejeter">Rejeter le paiement</Button>
                </div>
            </CardContent>
        </Card>

        <Link :href="`/espace-proprietaire/contrats/${contrat_id}`" class="block text-sm text-muted-foreground hover:underline">Voir le contrat →</Link>
    </div>
</template>
