<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

type Ligne = {
    id: number;
    bien: string | null;
    nom: string;
    email: string;
    telephone: string | null;
    message: string | null;
    souhait_debut: string | null;
    souhait_saisie: string | null;
    souhait_fin: string | null;
    confirmee_le: string | null;
    statut: string;
    notes: string | null;
};

const props = defineProps<{
    visites: {
        data: Ligne[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    statut: string;
    compteurs: Record<string, number>;
    succes: string | null;
}>();

const page = usePage();
const erreurs = computed(() => ((page.props as any).errors ?? {}) as Record<string, string>);

// Date de visite proposée (par défaut : le créneau souhaité) et motif facultatif, par demande
const dates = reactive<Record<number, string>>(
    Object.fromEntries(props.visites.data.map((v) => [v.id, v.souhait_saisie ?? ''])),
);
const motifs = reactive<Record<number, string>>({});

const onglets = [
    { cle: 'en_attente', libelle: 'À traiter' },
    { cle: 'confirmee', libelle: 'Confirmées' },
    { cle: 'effectuee', libelle: 'Effectuées' },
    { cle: 'refusee', libelle: 'Refusées' },
    { cle: 'annulee', libelle: 'Annulées' },
];

const libelles: Record<string, string> = {
    en_attente: 'À traiter',
    confirmee: 'Confirmée',
    effectuee: 'Effectuée',
    refusee: 'Refusée',
    annulee: 'Annulée',
};

function dateHeure(valeur: string | null): string {
    return valeur ? new Date(valeur).toLocaleString('fr-FR', { dateStyle: 'full', timeStyle: 'short' }) : '—';
}

function agir(visite: Ligne, action: string, donnees: Record<string, string> = {}) {
    router.post(`/espace-proprietaire/visites/${visite.id}/${action}`, donnees, { preserveScroll: true });
}

function confirmer(visite: Ligne) {
    agir(visite, 'confirmer', { confirmee_le: dates[visite.id] ?? '' });
}
</script>

<template>
    <Head title="Demandes de visite" />

    <div class="mx-auto w-full max-w-4xl space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold">Demandes de visite</h1>
            <Link href="/espace-proprietaire/biens" class="text-sm text-muted-foreground hover:underline">← Mes biens</Link>
        </div>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">{{ succes }}</p>
        <p v-if="erreurs.visite" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">
            {{ erreurs.visite }}
        </p>
        <p v-if="erreurs.confirmee_le" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">
            {{ erreurs.confirmee_le }}
        </p>

        <nav class="flex flex-wrap gap-2" aria-label="Statut des demandes">
            <Link
                v-for="onglet in onglets"
                :key="onglet.cle"
                :href="`/espace-proprietaire/visites?statut=${onglet.cle}`"
                class="rounded-md border px-3 py-1.5 text-sm"
                :class="statut === onglet.cle ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'"
            >
                {{ onglet.libelle }} ({{ compteurs[onglet.cle] ?? 0 }})
            </Link>
        </nav>

        <div v-if="visites.data.length === 0" class="rounded-lg border border-dashed p-10 text-center text-muted-foreground">
            Aucune demande dans cette catégorie.
        </div>

        <Card v-for="visite in visites.data" :key="visite.id">
            <CardContent class="space-y-3 p-4">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-medium">{{ visite.bien ?? 'Bien' }}</h2>
                    <Badge variant="secondary">{{ libelles[visite.statut] ?? visite.statut }}</Badge>
                </div>

                <div class="grid gap-1 text-sm sm:grid-cols-2">
                    <p><span class="text-muted-foreground">Visiteur :</span> {{ visite.nom }}</p>
                    <p><span class="text-muted-foreground">E-mail :</span> {{ visite.email }}</p>
                    <p v-if="visite.telephone"><span class="text-muted-foreground">Téléphone :</span> {{ visite.telephone }}</p>
                    <p><span class="text-muted-foreground">Souhait :</span> {{ dateHeure(visite.souhait_debut) }}</p>
                    <p v-if="visite.confirmee_le" class="sm:col-span-2">
                        <span class="text-muted-foreground">Visite fixée :</span> {{ dateHeure(visite.confirmee_le) }}
                    </p>
                </div>

                <p v-if="visite.message" class="whitespace-pre-line rounded-md bg-muted p-3 text-sm">{{ visite.message }}</p>
                <p v-if="visite.notes" class="text-sm"><span class="text-muted-foreground">Note :</span> {{ visite.notes }}</p>

                <!-- À traiter -->
                <div v-if="visite.statut === 'en_attente'" class="space-y-3 border-t pt-3">
                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label :for="`date-${visite.id}`" class="mb-1 block text-xs text-muted-foreground">Date et heure de la visite</label>
                            <input
                                :id="`date-${visite.id}`"
                                v-model="dates[visite.id]"
                                type="datetime-local"
                                class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                            />
                        </div>
                        <Button type="button" @click="confirmer(visite)">Confirmer</Button>
                    </div>
                    <div class="flex flex-wrap items-end gap-3">
                        <input
                            v-model="motifs[visite.id]"
                            type="text"
                            maxlength="500"
                            placeholder="Motif du refus (facultatif)"
                            class="h-9 min-w-64 flex-1 rounded-md border border-input bg-background px-3 text-sm"
                            :aria-label="`Motif du refus pour la demande ${visite.id}`"
                        />
                        <Button type="button" variant="outline" @click="agir(visite, 'refuser', { motif: motifs[visite.id] ?? '' })">
                            Refuser
                        </Button>
                    </div>
                </div>

                <!-- Confirmée -->
                <div v-if="visite.statut === 'confirmee'" class="flex flex-wrap items-center gap-3 border-t pt-3">
                    <Button type="button" @click="agir(visite, 'terminer')">Marquer comme effectuée</Button>
                    <Button type="button" variant="outline" @click="agir(visite, 'annuler', { motif: motifs[visite.id] ?? '' })">
                        Annuler la visite
                    </Button>
                </div>
            </CardContent>
        </Card>

        <nav v-if="visites.last_page > 1" class="flex items-center justify-between text-sm" aria-label="Pagination">
            <Link v-if="visites.prev_page_url" :href="visites.prev_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">← Précédent</Link>
            <span v-else />
            <span class="text-muted-foreground">Page {{ visites.current_page }} sur {{ visites.last_page }}</span>
            <Link v-if="visites.next_page_url" :href="visites.next_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">Suivant →</Link>
            <span v-else />
        </nav>
    </div>
</template>
