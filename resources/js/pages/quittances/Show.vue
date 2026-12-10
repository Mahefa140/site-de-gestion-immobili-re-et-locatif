<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

const props = defineProps<{
    quittance: {
        numero: string; emise_le: string | null; montant: number; devise: string; mode: string | null; date_paiement: string | null;
        periode_debut: string | null; periode_fin: string | null; reference_contrat: string;
    };
    bien: { titre: string | null; adresse: string | null; lieu: string };
    proprietaire: string | null;
    locataire: string | null;
}>();

const modes: Record<string, string> = { especes: 'espèces', virement: 'virement', mobile_money: 'mobile money', cheque: 'chèque', autre: 'autre mode' };

function prix(montant: number): string {
    return `${new Intl.NumberFormat('fr-FR').format(montant)} ${props.quittance.devise === 'MGA' ? 'Ar' : props.quittance.devise}`;
}

function date(valeur: string | null): string {
    if (!valeur) {
        return '—';
    }

    return new Date(valeur.length === 10 ? valeur + 'T00:00:00' : valeur).toLocaleDateString('fr-FR', { dateStyle: 'long' });
}

function imprimer() {
    window.print();
}
</script>

<template>
    <Head :title="`Quittance ${quittance.numero}`" />

    <div class="mx-auto max-w-2xl space-y-6">
        <div class="flex items-center justify-between print:hidden">
            <Link href="/mon-logement" class="text-sm text-muted-foreground hover:underline">← Retour</Link>
            <Button type="button" variant="outline" @click="imprimer">Imprimer / enregistrer en PDF</Button>
        </div>

        <article class="space-y-6 rounded-lg border p-8 print:border-0 print:p-0">
            <header class="flex flex-wrap items-start justify-between gap-2 border-b pb-4">
                <div>
                    <h1 class="text-2xl font-semibold">Quittance de loyer</h1>
                    <p class="text-sm text-muted-foreground">N° {{ quittance.numero }}</p>
                </div>
                <p class="text-sm">Émise le {{ date(quittance.emise_le) }}</p>
            </header>

            <section class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <p class="text-muted-foreground">Propriétaire</p>
                    <p class="font-medium">{{ proprietaire }}</p>
                </div>
                <div>
                    <p class="text-muted-foreground">Locataire</p>
                    <p class="font-medium">{{ locataire }}</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-muted-foreground">Logement</p>
                    <p class="font-medium">{{ bien.titre }}</p>
                    <p v-if="bien.adresse">{{ bien.adresse }}</p>
                    <p>{{ bien.lieu }}</p>
                </div>
            </section>

            <section class="space-y-2 rounded-md bg-muted p-4 text-sm print:border print:bg-transparent">
                <p>
                    Je soussigné(e) {{ proprietaire }}, propriétaire du logement désigné ci-dessus, reconnais avoir reçu de
                    {{ locataire }} la somme de <strong>{{ prix(quittance.montant) }}</strong>
                    <span v-if="quittance.mode"> par {{ modes[quittance.mode] ?? quittance.mode }}</span>,
                    le {{ date(quittance.date_paiement) }}, au titre du loyer et des charges pour la période du
                    {{ date(quittance.periode_debut) }} au {{ date(quittance.periode_fin) }}.
                </p>
                <p class="text-xs text-muted-foreground">Contrat {{ quittance.reference_contrat }}</p>
            </section>

            <footer class="text-xs text-muted-foreground">
                Document généré par la plateforme après validation du paiement par le propriétaire.
                Le modèle de quittance doit être validé selon le droit applicable avant tout usage officiel.
            </footer>
        </article>
    </div>
</template>
