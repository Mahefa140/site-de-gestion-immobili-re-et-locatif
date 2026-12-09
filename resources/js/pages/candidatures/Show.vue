<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

const props = defineProps<{
    candidature: {
        id: number;
        statut: string;
        message: string | null;
        profession: string | null;
        nb_occupants: number | null;
        date_emmenagement: string | null;
        message_proprietaire: string | null;
        depose: string | null;
        decide_le: string | null;
    };
    bien: { titre: string | null; slug: string | null };
    documents: { id: number; titre: string; categorie: string; taille: number; url: string; conserve_jusqu_au: string | null }[];
    peut_modifier: boolean;
    conservation_mois: number;
    max_documents: number;
    succes: string | null;
}>();

const form = useForm({ message: '', categorie_document: 'justificatif_revenus', documents: [] as File[] });
const champFichiers = ref<HTMLInputElement | null>(null);
const page = usePage();
const erreurs = computed(() => ((page.props as any).errors ?? {}) as Record<string, string>);

const libelles: Record<string, string> = {
    deposee: 'En cours d\'examen',
    infos_demandees: 'Informations demandées',
    acceptee: 'Acceptée',
    refusee: 'Refusée',
    retiree: 'Retirée',
};

const categories: Record<string, string> = {
    identite: 'Pièce d\'identité',
    justificatif_revenus: 'Justificatif de revenus',
    autre: 'Autre',
};

function choisir(evenement: Event) {
    form.documents = Array.from((evenement.target as HTMLInputElement).files ?? []);
}

function envoyer() {
    form.post(`/mes-candidatures/${props.candidature.id}/completer`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset('message', 'documents');
            if (champFichiers.value) {
                champFichiers.value.value = '';
            }
        },
    });
}

function retirer() {
    if (confirm('Retirer cette candidature ?')) {
        router.post(`/mes-candidatures/${props.candidature.id}/retirer`);
    }
}

function taille(octets: number): string {
    return octets > 1048576 ? `${(octets / 1048576).toFixed(1)} Mo` : `${Math.max(1, Math.round(octets / 1024))} Ko`;
}

function date(valeur: string | null): string {
    return valeur ? new Date(valeur).toLocaleDateString('fr-FR', { dateStyle: 'long' }) : '—';
}
</script>

<template>
    <Head title="Ma candidature" />

    <div class="mx-auto max-w-2xl space-y-6">
        <Link href="/mes-candidatures" class="text-sm text-muted-foreground hover:underline">← Mes candidatures</Link>

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold">{{ bien.titre ?? 'Bien indisponible' }}</h1>
            <Badge variant="secondary">{{ libelles[candidature.statut] ?? candidature.statut }}</Badge>
        </div>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">{{ succes }}</p>
        <p v-if="erreurs.message" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">{{ erreurs.message }}</p>
        <p v-if="erreurs.documents" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">{{ erreurs.documents }}</p>

        <Card v-if="candidature.message_proprietaire">
            <CardContent class="space-y-1 p-4 text-sm">
                <p class="font-medium">Message du propriétaire</p>
                <p class="whitespace-pre-line">{{ candidature.message_proprietaire }}</p>
                <p v-if="candidature.decide_le" class="text-xs text-muted-foreground">Le {{ date(candidature.decide_le) }}</p>
            </CardContent>
        </Card>

        <Card>
            <CardContent class="space-y-2 p-4 text-sm">
                <p class="text-xs text-muted-foreground">Déposée le {{ date(candidature.depose) }}</p>
                <p v-if="candidature.profession"><span class="text-muted-foreground">Profession :</span> {{ candidature.profession }}</p>
                <p v-if="candidature.nb_occupants"><span class="text-muted-foreground">Occupants :</span> {{ candidature.nb_occupants }}</p>
                <p v-if="candidature.date_emmenagement"><span class="text-muted-foreground">Emménagement souhaité :</span> {{ date(candidature.date_emmenagement) }}</p>
                <p v-if="candidature.message" class="whitespace-pre-line rounded-md bg-muted p-3">{{ candidature.message }}</p>
            </CardContent>
        </Card>

        <Card>
            <CardContent class="space-y-3 p-4">
                <h2 class="font-medium">Documents ({{ documents.length }}/{{ max_documents }})</h2>
                <p v-if="documents.length === 0" class="text-sm text-muted-foreground">Aucun document.</p>
                <ul v-else class="space-y-1 text-sm">
                    <li v-for="d in documents" :key="d.id" class="flex flex-wrap items-center justify-between gap-2">
                        <a :href="d.url" class="underline">{{ d.titre }}</a>
                        <span class="text-xs text-muted-foreground">
                            {{ categories[d.categorie] ?? d.categorie }} · {{ taille(d.taille) }}<span v-if="d.conserve_jusqu_au"> · supprimé le {{ date(d.conserve_jusqu_au) }}</span>
                        </span>
                    </li>
                </ul>
            </CardContent>
        </Card>

        <Card v-if="peut_modifier">
            <CardContent class="space-y-4 p-4">
                <h2 class="font-medium">{{ candidature.statut === 'infos_demandees' ? 'Répondre au propriétaire' : 'Compléter ma candidature' }}</h2>
                <form class="space-y-3" @submit.prevent="envoyer">
                    <textarea v-model="form.message" rows="3" maxlength="2000" placeholder="Votre message"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        aria-label="Votre message" />
                    <select v-model="form.categorie_document" class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm" aria-label="Type de documents">
                        <option value="identite">Pièce d'identité</option>
                        <option value="justificatif_revenus">Justificatif de revenus</option>
                        <option value="autre">Autre</option>
                    </select>
                    <input ref="champFichiers" type="file" multiple accept="application/pdf,image/jpeg,image/png" class="text-sm" @change="choisir" />
                    <p v-for="(m, cle) in form.errors" :key="cle" class="text-sm text-destructive">{{ m }}</p>
                    <div class="flex flex-wrap gap-3">
                        <Button type="submit" :disabled="form.processing">Envoyer</Button>
                        <Button type="button" variant="outline" @click="retirer">Retirer ma candidature</Button>
                    </div>
                </form>
                <p class="text-xs text-muted-foreground">Les documents sont conservés {{ conservation_mois }} mois puis supprimés.</p>
            </CardContent>
        </Card>
    </div>
</template>
