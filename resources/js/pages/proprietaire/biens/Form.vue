<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

type Photo = { id: number; url: string; miniature: string };

type BienEdition = {
    id: number;
    titre: string;
    categorie_id: number;
    ville_id: number;
    quartier: string | null;
    adresse: string | null;
    description: string | null;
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
    disponible_le: string | null;
    statut: string;
    equipements: number[];
    photos: Photo[];
    annonce: { statut: string; motif_refus: string | null } | null;
};

const props = defineProps<{
    bien: BienEdition | null;
    options: {
        villes: { id: number; nom: string }[];
        categories: { id: number; nom: string }[];
        equipements: { id: number; nom: string }[];
    };
    succes: string | null;
}>();

const b = props.bien;

const form = useForm({
    titre: b?.titre ?? '',
    categorie_id: b?.categorie_id ?? '',
    ville_id: b?.ville_id ?? '',
    quartier: b?.quartier ?? '',
    adresse: b?.adresse ?? '',
    description: b?.description ?? '',
    surface_m2: b?.surface_m2 ?? '',
    nb_pieces: b?.nb_pieces ?? '',
    nb_chambres: b?.nb_chambres ?? '',
    nb_salles_bain: b?.nb_salles_bain ?? '',
    est_meuble: b?.est_meuble ?? false,
    loyer: b?.loyer ?? '',
    charges: b?.charges ?? 0,
    depot_garantie: b?.depot_garantie ?? 0,
    devise: b?.devise ?? 'MGA',
    periodicite: b?.periodicite ?? 'mensuelle',
    conditions: b?.conditions ?? '',
    disponible_le: b?.disponible_le ?? '',
    equipements: (b?.equipements ?? []) as number[],
});

function enregistrer() {
    if (props.bien) {
        form.put(`/espace-proprietaire/biens/${props.bien.id}`, { preserveScroll: true });
    } else {
        form.post('/espace-proprietaire/biens');
    }
}

// ---- Photos
const photosForm = useForm<{ photos: File[] }>({ photos: [] });
const champFichiers = ref<HTMLInputElement | null>(null);
const erreursPhotos = computed(() => Object.values(photosForm.errors));

function choisirFichiers(evenement: Event) {
    photosForm.photos = Array.from((evenement.target as HTMLInputElement).files ?? []);
}

function envoyerPhotos() {
    if (!props.bien || photosForm.photos.length === 0) {
        return;
    }
    photosForm.post(`/espace-proprietaire/biens/${props.bien.id}/photos`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            photosForm.reset();
            if (champFichiers.value) {
                champFichiers.value.value = '';
            }
        },
    });
}

function supprimerPhoto(photo: Photo) {
    if (!props.bien || !confirm('Supprimer cette photo ?')) {
        return;
    }
    router.delete(`/espace-proprietaire/biens/${props.bien.id}/photos/${photo.id}`, { preserveScroll: true });
}

function definirPrincipale(photo: Photo) {
    if (!props.bien) {
        return;
    }
    router.patch(`/espace-proprietaire/biens/${props.bien.id}/photos/${photo.id}/principale`, {}, { preserveScroll: true });
}

// ---- Annonce
const page = usePage();
const erreurAnnonce = computed(() => ((page.props as any).errors ?? {}).annonce as string | undefined);
const peutSoumettre = computed(() => ['brouillon', 'refusee'].includes(props.bien?.annonce?.statut ?? ''));

const libellesAnnonce: Record<string, string> = {
    brouillon: 'Brouillon',
    en_attente: 'En attente de validation',
    approuvee: 'Approuvée',
    refusee: 'Refusée',
    publiee: 'Publiée',
    suspendue: 'Suspendue',
    archivee: 'Archivée',
};

function soumettre() {
    if (!props.bien) {
        return;
    }
    router.post(`/espace-proprietaire/biens/${props.bien.id}/annonce/soumettre`, {}, { preserveScroll: true });
}

const champ =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring';
const zone =
    'w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring';
const etiquette = 'mb-1 block text-sm font-medium';
const erreur = 'mt-1 text-sm text-destructive';
</script>

<template>
    <Head :title="bien ? 'Modifier le bien' : 'Ajouter un bien'" />

    <div class="mx-auto w-full max-w-4xl space-y-6 p-4 md:p-6">
        <Link href="/espace-proprietaire/biens" class="text-sm text-muted-foreground hover:underline">← Mes biens</Link>
        <h1 class="text-2xl font-semibold">{{ bien ? 'Modifier le bien' : 'Ajouter un bien' }}</h1>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">
            {{ succes }}
        </p>

        <!-- Annonce (uniquement en modification) -->
        <Card v-if="bien && bien.annonce">
            <CardContent class="space-y-3 p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <h2 class="font-medium">Annonce</h2>
                        <Badge variant="secondary">{{ libellesAnnonce[bien.annonce.statut] ?? bien.annonce.statut }}</Badge>
                    </div>
                    <Button v-if="peutSoumettre" type="button" @click="soumettre">Soumettre à validation</Button>
                </div>
                <p v-if="bien.annonce.statut === 'refusee' && bien.annonce.motif_refus" class="text-sm">
                    <strong>Motif du refus :</strong> {{ bien.annonce.motif_refus }}
                </p>
                <p v-if="erreurAnnonce" class="text-sm text-destructive" role="alert">{{ erreurAnnonce }}</p>
                <p v-if="peutSoumettre" class="text-xs text-muted-foreground">
                    Avant de soumettre : ajoutez au moins une photo et une description.
                </p>
            </CardContent>
        </Card>

        <!-- Informations du bien -->
        <form class="space-y-6" @submit.prevent="enregistrer">
            <Card>
                <CardContent class="grid gap-4 p-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="titre" :class="etiquette">Titre *</label>
                        <input id="titre" v-model="form.titre" type="text" maxlength="255" :class="champ" />
                        <p v-if="form.errors.titre" :class="erreur">{{ form.errors.titre }}</p>
                    </div>

                    <div>
                        <label for="categorie" :class="etiquette">Type de bien *</label>
                        <select id="categorie" v-model="form.categorie_id" :class="champ">
                            <option value="" disabled>Choisir…</option>
                            <option v-for="c in options.categories" :key="c.id" :value="c.id">{{ c.nom }}</option>
                        </select>
                        <p v-if="form.errors.categorie_id" :class="erreur">{{ form.errors.categorie_id }}</p>
                    </div>

                    <div>
                        <label for="ville" :class="etiquette">Ville *</label>
                        <select id="ville" v-model="form.ville_id" :class="champ">
                            <option value="" disabled>Choisir…</option>
                            <option v-for="v in options.villes" :key="v.id" :value="v.id">{{ v.nom }}</option>
                        </select>
                        <p v-if="form.errors.ville_id" :class="erreur">{{ form.errors.ville_id }}</p>
                    </div>

                    <div>
                        <label for="quartier" :class="etiquette">Quartier</label>
                        <input id="quartier" v-model="form.quartier" type="text" maxlength="150" :class="champ" />
                        <p v-if="form.errors.quartier" :class="erreur">{{ form.errors.quartier }}</p>
                    </div>

                    <div>
                        <label for="adresse" :class="etiquette">Adresse exacte (jamais affichée au public)</label>
                        <input id="adresse" v-model="form.adresse" type="text" maxlength="255" :class="champ" />
                        <p v-if="form.errors.adresse" :class="erreur">{{ form.errors.adresse }}</p>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="description" :class="etiquette">Description</label>
                        <textarea id="description" v-model="form.description" rows="5" maxlength="5000" :class="zone" />
                        <p v-if="form.errors.description" :class="erreur">{{ form.errors.description }}</p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="grid gap-4 p-4 sm:grid-cols-4">
                    <div>
                        <label for="surface" :class="etiquette">Surface (m²)</label>
                        <input id="surface" v-model="form.surface_m2" type="number" min="1" step="0.01" :class="champ" />
                        <p v-if="form.errors.surface_m2" :class="erreur">{{ form.errors.surface_m2 }}</p>
                    </div>
                    <div>
                        <label for="pieces" :class="etiquette">Pièces</label>
                        <input id="pieces" v-model="form.nb_pieces" type="number" min="0" :class="champ" />
                        <p v-if="form.errors.nb_pieces" :class="erreur">{{ form.errors.nb_pieces }}</p>
                    </div>
                    <div>
                        <label for="chambres" :class="etiquette">Chambres</label>
                        <input id="chambres" v-model="form.nb_chambres" type="number" min="0" :class="champ" />
                        <p v-if="form.errors.nb_chambres" :class="erreur">{{ form.errors.nb_chambres }}</p>
                    </div>
                    <div>
                        <label for="sdb" :class="etiquette">Salles de bain</label>
                        <input id="sdb" v-model="form.nb_salles_bain" type="number" min="0" :class="champ" />
                        <p v-if="form.errors.nb_salles_bain" :class="erreur">{{ form.errors.nb_salles_bain }}</p>
                    </div>
                    <label class="flex items-center gap-2 text-sm sm:col-span-4">
                        <input v-model="form.est_meuble" type="checkbox" class="size-4" />
                        Logement meublé
                    </label>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="grid gap-4 p-4 sm:grid-cols-3">
                    <div>
                        <label for="loyer" :class="etiquette">Loyer *</label>
                        <input id="loyer" v-model="form.loyer" type="number" min="0" step="0.01" :class="champ" />
                        <p v-if="form.errors.loyer" :class="erreur">{{ form.errors.loyer }}</p>
                    </div>
                    <div>
                        <label for="charges" :class="etiquette">Charges</label>
                        <input id="charges" v-model="form.charges" type="number" min="0" step="0.01" :class="champ" />
                        <p v-if="form.errors.charges" :class="erreur">{{ form.errors.charges }}</p>
                    </div>
                    <div>
                        <label for="depot" :class="etiquette">Dépôt de garantie</label>
                        <input id="depot" v-model="form.depot_garantie" type="number" min="0" step="0.01" :class="champ" />
                        <p v-if="form.errors.depot_garantie" :class="erreur">{{ form.errors.depot_garantie }}</p>
                    </div>
                    <div>
                        <label for="devise" :class="etiquette">Devise</label>
                        <select id="devise" v-model="form.devise" :class="champ">
                            <option value="MGA">Ariary (MGA)</option>
                            <option value="EUR">Euro (EUR)</option>
                            <option value="USD">Dollar (USD)</option>
                        </select>
                    </div>
                    <div>
                        <label for="periodicite" :class="etiquette">Périodicité</label>
                        <select id="periodicite" v-model="form.periodicite" :class="champ">
                            <option value="mensuelle">Mensuelle</option>
                            <option value="trimestrielle">Trimestrielle</option>
                            <option value="semestrielle">Semestrielle</option>
                            <option value="annuelle">Annuelle</option>
                        </select>
                    </div>
                    <div>
                        <label for="dispo" :class="etiquette">Disponible à partir du</label>
                        <input id="dispo" v-model="form.disponible_le" type="date" :class="champ" />
                        <p v-if="form.errors.disponible_le" :class="erreur">{{ form.errors.disponible_le }}</p>
                    </div>
                    <div class="sm:col-span-3">
                        <label for="conditions" :class="etiquette">Conditions de location</label>
                        <textarea id="conditions" v-model="form.conditions" rows="3" maxlength="3000" :class="zone" />
                        <p v-if="form.errors.conditions" :class="erreur">{{ form.errors.conditions }}</p>
                    </div>
                </CardContent>
            </Card>

            <Card v-if="options.equipements.length">
                <CardContent class="space-y-3 p-4">
                    <h2 class="font-medium">Équipements</h2>
                    <div class="grid gap-2 sm:grid-cols-3">
                        <label v-for="e in options.equipements" :key="e.id" class="flex items-center gap-2 text-sm">
                            <input v-model="form.equipements" type="checkbox" :value="e.id" class="size-4" />
                            {{ e.nom }}
                        </label>
                    </div>
                </CardContent>
            </Card>

            <div class="flex gap-3">
                <Button type="submit" :disabled="form.processing">
                    {{ bien ? 'Enregistrer les modifications' : 'Créer le bien' }}
                </Button>
                <Button as-child variant="outline">
                    <Link href="/espace-proprietaire/biens">Annuler</Link>
                </Button>
            </div>
        </form>

        <!-- Photos (uniquement en modification) -->
        <Card v-if="bien">
            <CardContent class="space-y-4 p-4">
                <h2 class="font-medium">Photos ({{ bien.photos.length }}/15)</h2>
                <p class="text-xs text-muted-foreground">
                    La première photo est l'image principale. Formats JPG, PNG ou WebP, 5 Mo maximum chacune.
                </p>

                <div v-if="bien.photos.length" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div v-for="(photo, i) in bien.photos" :key="photo.id" class="space-y-1">
                        <img :src="photo.miniature" alt="" class="h-28 w-full rounded-md object-cover" loading="lazy" />
                        <div class="flex items-center justify-between text-xs">
                            <span v-if="i === 0" class="font-medium">Principale</span>
                            <button v-else type="button" class="underline" @click="definirPrincipale(photo)">
                                Définir principale
                            </button>
                            <button type="button" class="text-destructive underline" @click="supprimerPhoto(photo)">
                                Supprimer
                            </button>
                        </div>
                    </div>
                </div>

                <form class="flex flex-wrap items-center gap-3" @submit.prevent="envoyerPhotos">
                    <input
                        ref="champFichiers"
                        type="file"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        class="text-sm"
                        @change="choisirFichiers"
                    />
                    <Button type="submit" variant="outline" :disabled="photosForm.processing || photosForm.photos.length === 0">
                        Envoyer
                    </Button>
                </form>
                <p v-for="message in erreursPhotos" :key="message" :class="erreur" role="alert">{{ message }}</p>
            </CardContent>
        </Card>
    </div>
</template>
