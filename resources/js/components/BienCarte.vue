<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';

const props = defineProps<{
    bien: {
        slug: string;
        titre: string;
        categorie: string | null;
        ville: string | null;
        quartier: string | null;
        loyer: number;
        devise: string;
        periodicite: string;
        nb_pieces: number | null;
        nb_chambres: number | null;
        surface_m2: number | null;
        est_meuble: boolean;
        image: string | null;
        est_favori: boolean;
    };
}>();

const page = usePage();
const connecte = computed(() => !!(page.props as any).auth?.user);

const periodes: Record<string, string> = {
    mensuelle: '/ mois',
    trimestrielle: '/ trimestre',
    semestrielle: '/ semestre',
    annuelle: '/ an',
};

function prix(montant: number, devise: string): string {
    return `${new Intl.NumberFormat('fr-FR').format(montant)} ${devise === 'MGA' ? 'Ar' : devise}`;
}

function basculer() {
    const url = `/favoris/${props.bien.slug}`;
    const options = { preserveScroll: true, preserveState: true };

    if (props.bien.est_favori) {
        router.delete(url, options);
    } else {
        router.put(url, {}, options);
    }
}

const classeCoeur = 'absolute right-3 top-3 rounded-full bg-background/90 p-2 shadow hover:bg-background';
</script>

<template>
    <div class="group relative">
        <Link :href="`/biens/${bien.slug}`" class="block">
            <Card class="h-full overflow-hidden transition group-hover:shadow-md">
                <img v-if="bien.image" :src="bien.image" :alt="bien.titre" loading="lazy" class="h-48 w-full object-cover" />
                <div v-else class="flex h-48 w-full items-center justify-center bg-muted text-sm text-muted-foreground">
                    Pas de photo
                </div>

                <CardContent class="space-y-2 p-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge v-if="bien.categorie" variant="secondary">{{ bien.categorie }}</Badge>
                        <Badge v-if="bien.est_meuble" variant="outline">Meublé</Badge>
                    </div>
                    <h2 class="font-medium group-hover:underline">{{ bien.titre }}</h2>
                    <p class="text-sm text-muted-foreground">{{ [bien.quartier, bien.ville].filter(Boolean).join(', ') }}</p>
                    <p class="text-sm text-muted-foreground">
                        <span v-if="bien.nb_pieces">{{ bien.nb_pieces }} pièces</span>
                        <span v-if="bien.nb_chambres"> · {{ bien.nb_chambres }} ch.</span>
                        <span v-if="bien.surface_m2"> · {{ bien.surface_m2 }} m²</span>
                    </p>
                    <p class="text-lg font-semibold">
                        {{ prix(bien.loyer, bien.devise) }}
                        <span class="text-sm font-normal text-muted-foreground">{{ periodes[bien.periodicite] }}</span>
                    </p>
                </CardContent>
            </Card>
        </Link>

        <button
            v-if="connecte"
            type="button"
            :class="[classeCoeur, bien.est_favori ? 'text-red-500' : 'text-foreground']"
            :aria-label="bien.est_favori ? 'Retirer des favoris' : 'Ajouter aux favoris'"
            :aria-pressed="bien.est_favori"
            @click="basculer"
        >
            <svg viewBox="0 0 24 24" class="size-5" :fill="bien.est_favori ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z" />
            </svg>
        </button>
        <Link v-else href="/login" :class="[classeCoeur, 'text-foreground']" aria-label="Se connecter pour enregistrer ce bien en favori">
            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z" />
            </svg>
        </Link>
    </div>
</template>
