<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import BienCarte from '@/components/BienCarte.vue';
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

defineProps<{
    vedettes: {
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
    total: number;
    villes: { id: number; nom: string }[];
    categories: { id: number; nom: string }[];
}>();

const recherche = reactive({ ville: '', categorie: '', prix_max: '' });

function chercher() {
    const donnees = Object.fromEntries(Object.entries(recherche).filter(([, valeur]) => valeur !== ''));
    router.get('/biens', donnees);
}

const champ =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Head title="Accueil" />

    <section class="mb-12 rounded-xl bg-muted/50 px-6 py-12 text-center">
        <h1 class="text-3xl font-semibold sm:text-4xl">Trouvez votre prochain logement</h1>
        <p class="mx-auto mt-3 max-w-xl text-muted-foreground">
            {{ total }} bien{{ total > 1 ? 's' : '' }} disponible{{ total > 1 ? 's' : '' }} à la location, publié{{ total > 1 ? 's' : '' }} et vérifié{{ total > 1 ? 's' : '' }} par notre équipe.
        </p>

        <form class="mx-auto mt-8 grid max-w-3xl gap-3 sm:grid-cols-4" @submit.prevent="chercher">
            <select v-model="recherche.ville" :class="champ" aria-label="Ville">
                <option value="">Toutes les villes</option>
                <option v-for="ville in villes" :key="ville.id" :value="String(ville.id)">{{ ville.nom }}</option>
            </select>
            <select v-model="recherche.categorie" :class="champ" aria-label="Type de bien">
                <option value="">Tous les types</option>
                <option v-for="categorie in categories" :key="categorie.id" :value="String(categorie.id)">{{ categorie.nom }}</option>
            </select>
            <input v-model="recherche.prix_max" type="number" min="0" placeholder="Loyer maximum" :class="champ" aria-label="Loyer maximum" />
            <Button type="submit" class="h-10">Rechercher</Button>
        </form>
    </section>

    <section>
        <div class="mb-6 flex items-center justify-between">
            <h2 class="text-xl font-semibold">Biens à la une</h2>
            <Link href="/biens" class="text-sm hover:underline">Voir tous les biens →</Link>
        </div>

        <div v-if="vedettes.length === 0" class="rounded-lg border border-dashed p-10 text-center text-muted-foreground">
            Aucun bien n'est publié pour le moment. Revenez bientôt !
        </div>
        <div v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <BienCarte v-for="bien in vedettes" :key="bien.slug" :bien="bien" />
        </div>
    </section>

    <section class="mt-16 rounded-xl border p-8 text-center">
        <h2 class="text-xl font-semibold">Vous êtes propriétaire ?</h2>
        <p class="mx-auto mt-2 max-w-xl text-sm text-muted-foreground">
            Créez un compte pour publier vos biens, recevoir les demandes de visite et suivre vos locations au même endroit.
        </p>
        <Button as-child class="mt-4">
            <Link href="/register">Créer un compte</Link>
        </Button>
    </section>
</template>
