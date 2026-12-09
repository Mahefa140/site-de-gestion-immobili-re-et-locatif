<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import BienCarte from '@/components/BienCarte.vue';
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

type BienResume = {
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
};

const props = defineProps<{
    biens: {
        data: BienResume[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filtres: Record<string, string | number | null | undefined>;
    villes: { id: number; nom: string }[];
    categories: { id: number; nom: string }[];
}>();

const form = reactive({
    q: String(props.filtres.q ?? ''),
    ville: String(props.filtres.ville ?? ''),
    categorie: String(props.filtres.categorie ?? ''),
    prix_min: String(props.filtres.prix_min ?? ''),
    prix_max: String(props.filtres.prix_max ?? ''),
    pieces: String(props.filtres.pieces ?? ''),
    tri: String(props.filtres.tri ?? 'recent'),
});

function appliquer() {
    const donnees = Object.fromEntries(Object.entries(form).filter(([, valeur]) => valeur !== ''));
    router.get('/biens', donnees, { preserveState: true, preserveScroll: true });
}

function reinitialiser() {
    Object.assign(form, { q: '', ville: '', categorie: '', prix_min: '', prix_max: '', pieces: '', tri: 'recent' });
    router.get('/biens');
}

const champ =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Head title="Biens à louer" />

    <h1 class="mb-6 text-2xl font-semibold">Biens à louer</h1>

    <form class="mb-8 grid gap-3 rounded-lg border p-4 sm:grid-cols-2 lg:grid-cols-4" @submit.prevent="appliquer">
        <input v-model="form.q" type="search" placeholder="Titre ou quartier" maxlength="100" :class="champ" />

        <select v-model="form.ville" :class="champ" aria-label="Ville">
            <option value="">Toutes les villes</option>
            <option v-for="ville in villes" :key="ville.id" :value="String(ville.id)">{{ ville.nom }}</option>
        </select>

        <select v-model="form.categorie" :class="champ" aria-label="Type de bien">
            <option value="">Tous les types</option>
            <option v-for="categorie in categories" :key="categorie.id" :value="String(categorie.id)">
                {{ categorie.nom }}
            </option>
        </select>

        <select v-model="form.pieces" :class="champ" aria-label="Nombre de pièces minimum">
            <option value="">Pièces : indifférent</option>
            <option v-for="n in [1, 2, 3, 4, 5]" :key="n" :value="String(n)">{{ n }}+ pièces</option>
        </select>

        <input v-model="form.prix_min" type="number" min="0" placeholder="Loyer minimum" :class="champ" />
        <input v-model="form.prix_max" type="number" min="0" placeholder="Loyer maximum" :class="champ" />

        <select v-model="form.tri" :class="champ" aria-label="Tri">
            <option value="recent">Plus récents</option>
            <option value="prix_asc">Loyer croissant</option>
            <option value="prix_desc">Loyer décroissant</option>
        </select>

        <div class="flex gap-2">
            <Button type="submit" class="flex-1">Rechercher</Button>
            <Button type="button" variant="outline" @click="reinitialiser">Effacer</Button>
        </div>
    </form>

    <p class="mb-4 text-sm text-muted-foreground">
        {{ biens.total }} bien{{ biens.total > 1 ? 's' : '' }} trouvé{{ biens.total > 1 ? 's' : '' }}
    </p>

    <div v-if="biens.data.length === 0" class="rounded-lg border border-dashed p-10 text-center text-muted-foreground">
        Aucun bien ne correspond à votre recherche.
    </div>

    <div v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <BienCarte v-for="bien in biens.data" :key="bien.slug" :bien="bien" />
    </div>

    <nav v-if="biens.last_page > 1" class="mt-8 flex items-center justify-between text-sm" aria-label="Pagination">
        <Link
            v-if="biens.prev_page_url"
            :href="biens.prev_page_url"
            preserve-scroll
            class="rounded-md border px-3 py-1.5 hover:bg-muted"
        >
            ← Précédent
        </Link>
        <span v-else />
        <span class="text-muted-foreground">Page {{ biens.current_page }} sur {{ biens.last_page }}</span>
        <Link
            v-if="biens.next_page_url"
            :href="biens.next_page_url"
            preserve-scroll
            class="rounded-md border px-3 py-1.5 hover:bg-muted"
        >
            Suivant →
        </Link>
        <span v-else />
    </nav>
</template>
