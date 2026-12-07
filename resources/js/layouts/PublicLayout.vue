<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const utilisateur = computed(() => (page.props as any).auth?.user ?? null);
const annee = new Date().getFullYear();
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <header class="border-b">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
                <Link href="/" class="text-lg font-semibold">Plateforme Immobilière</Link>
                <nav class="flex items-center gap-4 text-sm">
                    <Link href="/biens" class="hover:underline">Biens à louer</Link>
                    <Link v-if="utilisateur" href="/dashboard" class="hover:underline">Mon espace</Link>
                    <template v-else>
                        <Link href="/login" class="hover:underline">Connexion</Link>
                        <Link
                            href="/register"
                            class="rounded-md bg-primary px-3 py-1.5 text-primary-foreground hover:opacity-90"
                        >
                            Inscription
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
            <slot />
        </main>

        <footer class="border-t py-6 text-center text-sm text-muted-foreground">
            © {{ annee }} Plateforme Immobilière
        </footer>
    </div>
</template>
