<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const utilisateur = computed(() => (page.props as any).auth?.user ?? null);
// Liens de l'espace de l'utilisateur (propriétaire, administration, favoris), partagés par le serveur
const espaces = computed(() => ((page.props as any).espaces ?? []) as { titre: string; url: string }[]);
const annee = new Date().getFullYear();
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <header class="border-b print:hidden">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4">
                <Link href="/" class="text-lg font-semibold">Plateforme Immobilière</Link>
                <nav class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm" aria-label="Navigation principale">
                    <Link href="/biens" class="hover:underline">Biens à louer</Link>
                    <template v-if="utilisateur">
                        <Link v-for="espace in espaces" :key="espace.url" :href="espace.url" class="hover:underline">
                            {{ espace.titre }}
                        </Link>
                        <Link href="/dashboard" class="hover:underline">Mon compte</Link>
                    </template>
                    <template v-else>
                        <Link href="/login" class="hover:underline">Connexion</Link>
                        <Link href="/register" class="rounded-md bg-primary px-3 py-1.5 text-primary-foreground hover:opacity-90">
                            Inscription
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
            <slot />
        </main>

        <footer class="border-t py-6 text-center text-sm text-muted-foreground print:hidden">© {{ annee }} Plateforme Immobilière</footer>
    </div>
</template>
