<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import BienCarte from '@/components/BienCarte.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

defineProps<{
    favoris: {
        data: {
            slug: string;
            titre: string;
            categorie: string | null;
            ville: string | null;
            quartier: string | null;
            loyer: number;
            charges: number;
            devise: string;
            periodicite: string;
            nb_pieces: number | null;
            nb_chambres: number | null;
            surface_m2: number | null;
            est_meuble: boolean;
            image: string | null;
            est_favori: boolean;
        }[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}>();
</script>

<template>
    <Head title="Mes favoris" />

    <h1 class="mb-6 text-2xl font-semibold">Mes favoris</h1>

    <div v-if="favoris.data.length === 0" class="rounded-lg border border-dashed p-10 text-center text-muted-foreground">
        <p>Vous n'avez aucun favori disponible.</p>
        <Link href="/biens" class="mt-2 inline-block underline">Parcourir les biens à louer</Link>
    </div>

    <div v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <BienCarte v-for="bien in favoris.data" :key="bien.slug" :bien="bien" />
    </div>

    <nav v-if="favoris.last_page > 1" class="mt-8 flex items-center justify-between text-sm" aria-label="Pagination">
        <Link v-if="favoris.prev_page_url" :href="favoris.prev_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">← Précédent</Link>
        <span v-else />
        <span class="text-muted-foreground">Page {{ favoris.current_page }} sur {{ favoris.last_page }}</span>
        <Link v-if="favoris.next_page_url" :href="favoris.next_page_url" class="rounded-md border px-3 py-1.5 hover:bg-muted">Suivant →</Link>
        <span v-else />
    </nav>
</template>
