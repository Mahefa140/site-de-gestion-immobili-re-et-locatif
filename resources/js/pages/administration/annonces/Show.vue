<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

const props = defineProps<{
    annonce: {
        id: number;
        statut: string;
        titre: string;
        contenu: string | null;
        motif_refus: string | null;
        soumise_le: string | null;
        examinee_le: string | null;
        examinateur: string | null;
    };
    bien: {
        titre: string;
        statut: string;
        categorie: string | null;
        ville: string | null;
        quartier: string | null;
        adresse: string | null;
        surface_m2: number | null;
        nb_pieces: number | null;
        nb_chambres: number | null;
        nb_salles_bain: number | null;
        est_meuble: boolean;
        loyer: number;
        charges: number;
        depot_garantie: number;
        devise: string;
        periodicite: string;
        conditions: string | null;
        equipements: string[];
        photos: { url: string; miniature: string }[];
    };
    proprietaire: { nom: string | null; email: string | null; telephone: string | null };
    succes: string | null;
}>();

const page = usePage();
const erreurModeration = computed(() => ((page.props as any).errors ?? {}).moderation as string | undefined);

const indexPhoto = ref(0);
const photoActive = computed(() => props.bien.photos[indexPhoto.value] ?? null);

const refus = useForm({ motif: '' });
const suspension = useForm({ motif: '' });

const base = `/administration/annonces/${props.annonce.id}`;

function approuver() {
    router.post(`${base}/approuver`, {}, { preserveScroll: true });
}

function reactiver() {
    router.post(`${base}/reactiver`, {}, { preserveScroll: true });
}

function refuser() {
    refus.post(`${base}/refuser`, { preserveScroll: true });
}

function suspendre() {
    suspension.post(`${base}/suspendre`, { preserveScroll: true });
}

const libelles: Record<string, string> = {
    brouillon: 'Brouillon',
    en_attente: 'En attente de validation',
    approuvee: 'Approuvée',
    refusee: 'Refusée',
    publiee: 'Publiée',
    suspendue: 'Suspendue',
    archivee: 'Archivée',
};

const periodes: Record<string, string> = {
    mensuelle: 'par mois',
    trimestrielle: 'par trimestre',
    semestrielle: 'par semestre',
    annuelle: 'par an',
};

function prix(montant: number): string {
    return `${new Intl.NumberFormat('fr-FR').format(montant)} ${props.bien.devise === 'MGA' ? 'Ar' : props.bien.devise}`;
}

function dateHeure(valeur: string | null): string {
    return valeur ? new Date(valeur).toLocaleString('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }) : '—';
}

const zone =
    'w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Head :title="`Modération : ${annonce.titre}`" />

    <div class="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
        <Link href="/administration/annonces" class="text-sm text-muted-foreground hover:underline">← Annonces</Link>

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold">{{ annonce.titre }}</h1>
            <Badge variant="secondary">{{ libelles[annonce.statut] ?? annonce.statut }}</Badge>
        </div>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">
            {{ succes }}
        </p>
        <p v-if="erreurModeration" class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm" role="alert">
            {{ erreurModeration }}
        </p>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div>
                    <img v-if="photoActive" :src="photoActive.url" :alt="bien.titre" class="h-72 w-full rounded-lg object-cover" />
                    <div v-else class="flex h-72 w-full items-center justify-center rounded-lg bg-muted text-muted-foreground">
                        Aucune photo
                    </div>
                    <div v-if="bien.photos.length > 1" class="mt-3 flex gap-2 overflow-x-auto">
                        <button
                            v-for="(photo, i) in bien.photos"
                            :key="photo.url"
                            type="button"
                            class="shrink-0 overflow-hidden rounded-md border-2"
                            :class="i === indexPhoto ? 'border-primary' : 'border-transparent'"
                            :aria-label="`Photo ${i + 1}`"
                            @click="indexPhoto = i"
                        >
                            <img :src="photo.miniature" alt="" class="h-16 w-24 object-cover" loading="lazy" />
                        </button>
                    </div>
                </div>

                <Card>
                    <CardContent class="space-y-3 p-4 text-sm">
                        <div class="flex flex-wrap gap-2">
                            <Badge v-if="bien.categorie" variant="secondary">{{ bien.categorie }}</Badge>
                            <Badge v-if="bien.est_meuble" variant="outline">Meublé</Badge>
                            <Badge variant="outline">Bien : {{ bien.statut }}</Badge>
                        </div>
                        <p>{{ [bien.quartier, bien.ville].filter(Boolean).join(', ') }}</p>
                        <p v-if="bien.adresse" class="text-muted-foreground">Adresse exacte : {{ bien.adresse }}</p>
                        <p>
                            <span v-if="bien.surface_m2">{{ bien.surface_m2 }} m² · </span>
                            <span v-if="bien.nb_pieces">{{ bien.nb_pieces }} pièces · </span>
                            <span v-if="bien.nb_chambres">{{ bien.nb_chambres }} chambres · </span>
                            <span v-if="bien.nb_salles_bain">{{ bien.nb_salles_bain }} salles de bain</span>
                        </p>
                        <p class="font-medium">
                            Loyer : {{ prix(bien.loyer) }} {{ periodes[bien.periodicite] }} · Charges : {{ prix(bien.charges) }} ·
                            Dépôt : {{ prix(bien.depot_garantie) }}
                        </p>
                        <div v-if="bien.equipements.length" class="flex flex-wrap gap-2">
                            <Badge v-for="e in bien.equipements" :key="e" variant="outline">{{ e }}</Badge>
                        </div>
                    </CardContent>
                </Card>

                <section>
                    <h2 class="mb-2 font-medium">Texte de l'annonce</h2>
                    <p v-if="annonce.contenu" class="whitespace-pre-line text-sm leading-relaxed">{{ annonce.contenu }}</p>
                    <p v-else class="text-sm text-muted-foreground">Aucune description.</p>
                </section>

                <section v-if="bien.conditions">
                    <h2 class="mb-2 font-medium">Conditions de location</h2>
                    <p class="whitespace-pre-line text-sm leading-relaxed">{{ bien.conditions }}</p>
                </section>
            </div>

            <aside class="space-y-4">
                <Card>
                    <CardContent class="space-y-1 p-4 text-sm">
                        <h2 class="font-medium">Propriétaire</h2>
                        <p>{{ proprietaire.nom ?? '—' }}</p>
                        <p class="text-muted-foreground">{{ proprietaire.email }}</p>
                        <p v-if="proprietaire.telephone" class="text-muted-foreground">{{ proprietaire.telephone }}</p>
                        <p class="border-t pt-2 text-xs text-muted-foreground">Soumise le {{ dateHeure(annonce.soumise_le) }}</p>
                        <p v-if="annonce.examinee_le" class="text-xs text-muted-foreground">
                            Dernière décision : {{ dateHeure(annonce.examinee_le) }} par {{ annonce.examinateur ?? '—' }}
                        </p>
                        <p v-if="annonce.motif_refus" class="border-t pt-2 text-xs">
                            <strong>Motif enregistré :</strong> {{ annonce.motif_refus }}
                        </p>
                    </CardContent>
                </Card>

                <!-- À valider -->
                <Card v-if="annonce.statut === 'en_attente'">
                    <CardContent class="space-y-4 p-4">
                        <h2 class="font-medium">Décision</h2>
                        <Button type="button" class="w-full" @click="approuver">Approuver et publier</Button>

                        <form class="space-y-2 border-t pt-4" @submit.prevent="refuser">
                            <label for="motif-refus" class="text-sm font-medium">Refuser : motif (visible du propriétaire)</label>
                            <textarea id="motif-refus" v-model="refus.motif" rows="3" maxlength="1000" :class="zone" />
                            <p v-if="refus.errors.motif" class="text-sm text-destructive">{{ refus.errors.motif }}</p>
                            <Button type="submit" variant="outline" class="w-full" :disabled="refus.processing">Refuser l'annonce</Button>
                        </form>
                    </CardContent>
                </Card>

                <!-- Publiée -->
                <Card v-if="annonce.statut === 'publiee'">
                    <CardContent class="space-y-2 p-4">
                        <h2 class="font-medium">Suspendre l'annonce</h2>
                        <form class="space-y-2" @submit.prevent="suspendre">
                            <label for="motif-suspension" class="text-sm">Motif (visible du propriétaire)</label>
                            <textarea id="motif-suspension" v-model="suspension.motif" rows="3" maxlength="1000" :class="zone" />
                            <p v-if="suspension.errors.motif" class="text-sm text-destructive">{{ suspension.errors.motif }}</p>
                            <Button type="submit" variant="outline" class="w-full" :disabled="suspension.processing">Suspendre</Button>
                        </form>
                    </CardContent>
                </Card>

                <!-- Suspendue -->
                <Card v-if="annonce.statut === 'suspendue'">
                    <CardContent class="space-y-2 p-4">
                        <h2 class="font-medium">Annonce suspendue</h2>
                        <Button type="button" class="w-full" @click="reactiver">Réactiver</Button>
                    </CardContent>
                </Card>
            </aside>
        </div>
    </div>
</template>
