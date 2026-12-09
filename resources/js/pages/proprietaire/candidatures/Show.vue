<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

const props = defineProps<{
    candidature: {
        id: number;
        statut: string;
        message: string | null;
        profession: string | null;
        nb_occupants: number | null;
        date_emmenagement: string | null;
        motif: string | null;
        depose: string | null;
        decide_le: string | null;
    };
    bien: { titre: string | null };
    contrat_id: number | null;
    peut_creer_contrat: boolean;
    candidat: { nom: string | null; email: string | null; telephone: string | null };
    documents: { id: number; titre: string; categorie: string; taille: number; url: string }[];
    succes: string | null;
}>();

const page = usePage();
const erreurs = computed(() => ((page.props as any).errors ?? {}) as Record<string, string>);

const motif = ref('');
const base = `/espace-proprietaire/candidatures/${props.candidature.id}`;

const peutDecider = computed(() => ['deposee', 'infos_demandees'].includes(props.candidature.statut));
const peutDemanderInfos = computed(() => props.candidature.statut === 'deposee');

function agir(action: string) {
    router.post(`${base}/${action}`, { motif: motif.value }, { preserveScroll: true, onSuccess: () => (motif.value = '') });
}

const libelles: Record<string, string> = {
    deposee: 'À examiner',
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

function taille(octets: number): string {
    return octets > 1048576 ? `${(octets / 1048576).toFixed(1)} Mo` : `${Math.max(1, Math.round(octets / 1024))} Ko`;
}

function date(valeur: string | null): string {
    return valeur ? new Date(valeur).toLocaleDateString('fr-FR', { dateStyle: 'long' }) : '—';
}
</script>

<template>
    <Head title="Candidature" />

    <div class="mx-auto w-full max-w-3xl space-y-6 p-4 md:p-6">
        <Link href="/espace-proprietaire/candidatures" class="text-sm text-muted-foreground hover:underline">← Candidatures</Link>

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold">{{ candidat.nom ?? 'Candidat' }}</h1>
            <Badge variant="secondary">{{ libelles[candidature.statut] ?? candidature.statut }}</Badge>
        </div>
        <p class="text-sm text-muted-foreground">Pour : {{ bien.titre }} · déposée le {{ date(candidature.depose) }}</p>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">{{ succes }}</p>
        <p v-if="erreurs.candidature" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">{{ erreurs.candidature }}</p>
        <p v-if="erreurs.motif" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">{{ erreurs.motif }}</p>

        <Card>
            <CardContent class="space-y-2 p-4 text-sm">
                <p><span class="text-muted-foreground">E-mail :</span> {{ candidat.email }}</p>
                <p v-if="candidat.telephone"><span class="text-muted-foreground">Téléphone :</span> {{ candidat.telephone }}</p>
                <p v-if="candidature.profession"><span class="text-muted-foreground">Profession :</span> {{ candidature.profession }}</p>
                <p v-if="candidature.nb_occupants"><span class="text-muted-foreground">Occupants :</span> {{ candidature.nb_occupants }}</p>
                <p v-if="candidature.date_emmenagement"><span class="text-muted-foreground">Emménagement souhaité :</span> {{ date(candidature.date_emmenagement) }}</p>
                <p v-if="candidature.message" class="whitespace-pre-line rounded-md bg-muted p-3">{{ candidature.message }}</p>
            </CardContent>
        </Card>

        <Card>
            <CardContent class="space-y-2 p-4">
                <h2 class="font-medium">Documents</h2>
                <p v-if="documents.length === 0" class="text-sm text-muted-foreground">Aucun document joint.</p>
                <ul v-else class="space-y-1 text-sm">
                    <li v-for="d in documents" :key="d.id" class="flex flex-wrap items-center justify-between gap-2">
                        <a :href="d.url" class="underline">{{ d.titre }}</a>
                        <span class="text-xs text-muted-foreground">{{ categories[d.categorie] ?? d.categorie }} · {{ taille(d.taille) }}</span>
                    </li>
                </ul>
                <p class="text-xs text-muted-foreground">Documents confidentiels : ne les partagez pas et ne les téléchargez que si nécessaire.</p>
            </CardContent>
        </Card>

        <Card v-if="candidature.motif">
            <CardContent class="space-y-1 p-4 text-sm">
                <p class="font-medium">Votre message au candidat</p>
                <p class="whitespace-pre-line">{{ candidature.motif }}</p>
                <p v-if="candidature.decide_le" class="text-xs text-muted-foreground">Le {{ date(candidature.decide_le) }}</p>
            </CardContent>
        </Card>

        <Card v-if="peut_creer_contrat || contrat_id">
            <CardContent class="flex flex-wrap items-center justify-between gap-3 p-4">
                <p class="text-sm">{{ contrat_id ? 'Un contrat existe pour cette candidature.' : 'Candidature acceptée : vous pouvez créer le contrat de location.' }}</p>
                <Link
                    :href="contrat_id ? `/espace-proprietaire/contrats/${contrat_id}` : `/espace-proprietaire/candidatures/${candidature.id}/contrat/creer`"
                    class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90"
                >
                    {{ contrat_id ? 'Voir le contrat' : 'Créer le contrat' }}
                </Link>
            </CardContent>
        </Card>

        <Card v-if="peutDecider">
            <CardContent class="space-y-3 p-4">
                <h2 class="font-medium">Décision</h2>
                <label for="motif" class="block text-sm text-muted-foreground">
                    Message au candidat (obligatoire pour demander des informations, facultatif sinon)
                </label>
                <textarea id="motif" v-model="motif" rows="3" maxlength="1000"
                    class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                <div class="flex flex-wrap gap-3">
                    <Button type="button" @click="agir('accepter')">Accepter</Button>
                    <Button v-if="peutDemanderInfos" type="button" variant="outline" @click="agir('demander-infos')">Demander des informations</Button>
                    <Button type="button" variant="outline" @click="agir('refuser')">Refuser</Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
