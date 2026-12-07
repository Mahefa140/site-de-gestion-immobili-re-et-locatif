<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

const props = defineProps<{
    bien: {
        slug: string;
        titre: string;
        categorie: string | null;
        ville: string | null;
        quartier: string | null;
        description: string | null;
        conditions: string | null;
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
        disponible_le: string | null;
        equipements: string[];
        photos: { url: string; miniature: string }[];
    };
}>();

const indexPhoto = ref(0);
const photoActive = computed(() => props.bien.photos[indexPhoto.value] ?? null);

const periodes: Record<string, string> = {
    mensuelle: 'par mois',
    trimestrielle: 'par trimestre',
    semestrielle: 'par semestre',
    annuelle: 'par an',
};

function prix(montant: number): string {
    const symbole = props.bien.devise === 'MGA' ? 'Ar' : props.bien.devise;

    return `${new Intl.NumberFormat('fr-FR').format(montant)} ${symbole}`;
}

function dateFr(valeur: string): string {
    return new Date(valeur + 'T00:00:00').toLocaleDateString('fr-FR', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}
</script>

<template>
    <Head :title="bien.titre" />

    <Link href="/biens" class="mb-4 inline-block text-sm text-muted-foreground hover:underline">
        ← Retour aux biens
    </Link>

    <div class="grid gap-8 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div>
                <img
                    v-if="photoActive"
                    :src="photoActive.url"
                    :alt="bien.titre"
                    class="h-80 w-full rounded-lg object-cover"
                />
                <div v-else class="flex h-80 w-full items-center justify-center rounded-lg bg-muted text-muted-foreground">
                    Pas de photo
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

            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <Badge v-if="bien.categorie" variant="secondary">{{ bien.categorie }}</Badge>
                    <Badge v-if="bien.est_meuble" variant="outline">Meublé</Badge>
                </div>
                <h1 class="text-2xl font-semibold">{{ bien.titre }}</h1>
                <p class="text-muted-foreground">{{ [bien.quartier, bien.ville].filter(Boolean).join(', ') }}</p>
            </div>

            <dl class="grid grid-cols-2 gap-4 rounded-lg border p-4 text-sm sm:grid-cols-4">
                <div v-if="bien.surface_m2">
                    <dt class="text-muted-foreground">Surface</dt>
                    <dd class="font-medium">{{ bien.surface_m2 }} m²</dd>
                </div>
                <div v-if="bien.nb_pieces">
                    <dt class="text-muted-foreground">Pièces</dt>
                    <dd class="font-medium">{{ bien.nb_pieces }}</dd>
                </div>
                <div v-if="bien.nb_chambres">
                    <dt class="text-muted-foreground">Chambres</dt>
                    <dd class="font-medium">{{ bien.nb_chambres }}</dd>
                </div>
                <div v-if="bien.nb_salles_bain">
                    <dt class="text-muted-foreground">Salles de bain</dt>
                    <dd class="font-medium">{{ bien.nb_salles_bain }}</dd>
                </div>
            </dl>

            <section v-if="bien.description">
                <h2 class="mb-2 text-lg font-medium">Description</h2>
                <p class="whitespace-pre-line text-sm leading-relaxed">{{ bien.description }}</p>
            </section>

            <section v-if="bien.equipements.length">
                <h2 class="mb-2 text-lg font-medium">Équipements</h2>
                <div class="flex flex-wrap gap-2">
                    <Badge v-for="equipement in bien.equipements" :key="equipement" variant="outline">
                        {{ equipement }}
                    </Badge>
                </div>
            </section>

            <section v-if="bien.conditions">
                <h2 class="mb-2 text-lg font-medium">Conditions de location</h2>
                <p class="whitespace-pre-line text-sm leading-relaxed">{{ bien.conditions }}</p>
            </section>
        </div>

        <aside>
            <Card class="sticky top-6">
                <CardContent class="space-y-3 p-5">
                    <p class="text-2xl font-semibold">{{ prix(bien.loyer) }}</p>
                    <p class="-mt-2 text-sm text-muted-foreground">{{ periodes[bien.periodicite] }}</p>

                    <dl class="space-y-1 border-t pt-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Charges</dt>
                            <dd>{{ prix(bien.charges) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Dépôt de garantie</dt>
                            <dd>{{ prix(bien.depot_garantie) }}</dd>
                        </div>
                        <div v-if="bien.disponible_le" class="flex justify-between">
                            <dt class="text-muted-foreground">Disponible le</dt>
                            <dd>{{ dateFr(bien.disponible_le) }}</dd>
                        </div>
                    </dl>

                    <p class="border-t pt-3 text-xs text-muted-foreground">
                        La localisation exacte est communiquée lors de la prise de contact.
                    </p>
                </CardContent>
            </Card>
        </aside>
    </div>
</template>
