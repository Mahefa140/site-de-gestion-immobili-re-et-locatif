<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

const props = defineProps<{
    succes: string | null;
    utilisateur: { nom: string; email: string } | null;
    peut_demander_visite: boolean;
    est_favori: boolean;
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

const formulaire = useForm({
    nom_visiteur: props.utilisateur?.nom ?? '',
    email_visiteur: props.utilisateur?.email ?? '',
    telephone_visiteur: '',
    souhait_debut: '',
    souhait_fin: '',
    message: '',
    consentement: false,
    site_web: '', // champ piège anti-robots : doit rester vide
});

function demanderVisite() {
    formulaire.post(`/biens/${props.bien.slug}/visite`, {
        preserveScroll: true,
        onSuccess: () => formulaire.reset('telephone_visiteur', 'souhait_debut', 'souhait_fin', 'message', 'consentement'),
    });
}

const champ =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring';
const erreur = 'mt-1 text-xs text-destructive';

const connecte = computed(() => !!(usePage().props as any).auth?.user);

function basculerFavori() {
    const url = `/favoris/${props.bien.slug}`;
    const options = { preserveScroll: true, preserveState: true };

    if (props.est_favori) {
        router.delete(url, options);
    } else {
        router.put(url, {}, options);
    }
}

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

    <p v-if="succes" class="mb-4 rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">
        {{ succes }}
    </p>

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
                <div class="flex items-start justify-between gap-3">
                    <h1 class="text-2xl font-semibold">{{ bien.titre }}</h1>
                    <button
                        v-if="connecte"
                        type="button"
                        class="shrink-0 rounded-md border px-3 py-1.5 text-sm hover:bg-muted"
                        :class="est_favori ? 'text-red-500' : ''"
                        :aria-pressed="est_favori"
                        @click="basculerFavori"
                    >
                        {{ est_favori ? '♥ Dans mes favoris' : '♡ Ajouter aux favoris' }}
                    </button>
                    <Link v-else href="/login" class="shrink-0 rounded-md border px-3 py-1.5 text-sm hover:bg-muted">
                        ♡ Se connecter pour enregistrer
                    </Link>
                </div>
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

            <div v-if="peut_demander_visite" class="mt-4">
                <Link
                    :href="`/biens/${bien.slug}/candidature`"
                    class="block w-full rounded-md bg-primary px-4 py-2 text-center text-sm font-medium text-primary-foreground hover:opacity-90"
                >
                    Déposer une candidature
                </Link>
                <p class="mt-1 text-center text-xs text-muted-foreground">Un compte est nécessaire.</p>
            </div>

            <Card v-if="peut_demander_visite" class="mt-4">
                <CardContent class="p-5">
                    <h2 class="mb-3 font-medium">Demander une visite</h2>

                    <form class="space-y-3" @submit.prevent="demanderVisite">
                        <div>
                            <label for="v-nom" class="mb-1 block text-sm">Nom *</label>
                            <input id="v-nom" v-model="formulaire.nom_visiteur" type="text" maxlength="150" autocomplete="name" :class="champ" />
                            <p v-if="formulaire.errors.nom_visiteur" :class="erreur">{{ formulaire.errors.nom_visiteur }}</p>
                        </div>
                        <div>
                            <label for="v-email" class="mb-1 block text-sm">E-mail *</label>
                            <input id="v-email" v-model="formulaire.email_visiteur" type="email" maxlength="255" autocomplete="email" :class="champ" />
                            <p v-if="formulaire.errors.email_visiteur" :class="erreur">{{ formulaire.errors.email_visiteur }}</p>
                        </div>
                        <div>
                            <label for="v-tel" class="mb-1 block text-sm">Téléphone</label>
                            <input id="v-tel" v-model="formulaire.telephone_visiteur" type="tel" maxlength="30" autocomplete="tel" :class="champ" />
                            <p v-if="formulaire.errors.telephone_visiteur" :class="erreur">{{ formulaire.errors.telephone_visiteur }}</p>
                        </div>
                        <div>
                            <label for="v-debut" class="mb-1 block text-sm">Date et heure souhaitées *</label>
                            <input id="v-debut" v-model="formulaire.souhait_debut" type="datetime-local" :class="champ" />
                            <p v-if="formulaire.errors.souhait_debut" :class="erreur">{{ formulaire.errors.souhait_debut }}</p>
                        </div>
                        <div>
                            <label for="v-fin" class="mb-1 block text-sm">Jusqu'à (facultatif)</label>
                            <input id="v-fin" v-model="formulaire.souhait_fin" type="datetime-local" :class="champ" />
                            <p v-if="formulaire.errors.souhait_fin" :class="erreur">{{ formulaire.errors.souhait_fin }}</p>
                        </div>
                        <div>
                            <label for="v-message" class="mb-1 block text-sm">Message</label>
                            <textarea
                                id="v-message"
                                v-model="formulaire.message"
                                rows="3"
                                maxlength="1000"
                                class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            />
                            <p v-if="formulaire.errors.message" :class="erreur">{{ formulaire.errors.message }}</p>
                        </div>

                        <!-- Champ piège : invisible pour les humains -->
                        <input v-model="formulaire.site_web" type="text" name="site_web" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />

                        <label class="flex items-start gap-2 text-xs text-muted-foreground">
                            <input v-model="formulaire.consentement" type="checkbox" class="mt-0.5 size-4" />
                            <span>
                                J'accepte que mes coordonnées soient transmises au propriétaire pour organiser cette visite.
                            </span>
                        </label>
                        <p v-if="formulaire.errors.consentement" :class="erreur">{{ formulaire.errors.consentement }}</p>

                        <Button type="submit" class="w-full" :disabled="formulaire.processing">Envoyer la demande</Button>
                    </form>
                </CardContent>
            </Card>
        </aside>
    </div>
</template>
