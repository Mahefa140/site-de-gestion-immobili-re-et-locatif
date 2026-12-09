<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

const props = defineProps<{
    bien: { slug: string; titre: string; ville: string | null; quartier: string | null; loyer: number; devise: string };
    utilisateur: { nom: string; email: string; telephone: string | null };
    conservation_mois: number;
    max_documents: number;
}>();

const form = useForm({
    message: '',
    date_emmenagement_souhaitee: '',
    nb_occupants: '',
    profession: '',
    categorie_document: 'justificatif_revenus',
    documents: [] as File[],
    consentement: false,
});

function choisir(evenement: Event) {
    form.documents = Array.from((evenement.target as HTMLInputElement).files ?? []);
}

function envoyer() {
    form.post(`/biens/${props.bien.slug}/candidature`, { forceFormData: true });
}

function prix(montant: number): string {
    return `${new Intl.NumberFormat('fr-FR').format(montant)} ${props.bien.devise === 'MGA' ? 'Ar' : props.bien.devise}`;
}

const erreursDocuments = () => Object.entries(form.errors).filter(([cle]) => cle.startsWith('documents')).map(([, m]) => m);

const champ =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring';
const erreur = 'mt-1 text-sm text-destructive';
</script>

<template>
    <Head title="Déposer une candidature" />

    <div class="mx-auto max-w-2xl space-y-6">
        <Link :href="`/biens/${bien.slug}`" class="text-sm text-muted-foreground hover:underline">← Retour au bien</Link>
        <h1 class="text-2xl font-semibold">Déposer une candidature</h1>

        <Card>
            <CardContent class="space-y-1 p-4 text-sm">
                <p class="font-medium">{{ bien.titre }}</p>
                <p class="text-muted-foreground">{{ [bien.quartier, bien.ville].filter(Boolean).join(', ') }} · {{ prix(bien.loyer) }}</p>
                <p class="border-t pt-2 text-muted-foreground">
                    Le propriétaire verra votre nom ({{ utilisateur.nom }}), votre e-mail
                    <span v-if="utilisateur.telephone">et votre téléphone</span>, ainsi que les informations ci-dessous.
                </p>
            </CardContent>
        </Card>

        <form class="space-y-5" @submit.prevent="envoyer">
            <div>
                <label for="message" class="mb-1 block text-sm font-medium">Présentez-vous</label>
                <textarea id="message" v-model="form.message" rows="5" maxlength="2000"
                    class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                <p v-if="form.errors.message" :class="erreur">{{ form.errors.message }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="date" class="mb-1 block text-sm font-medium">Emménagement souhaité</label>
                    <input id="date" v-model="form.date_emmenagement_souhaitee" type="date" :class="champ" />
                    <p v-if="form.errors.date_emmenagement_souhaitee" :class="erreur">{{ form.errors.date_emmenagement_souhaitee }}</p>
                </div>
                <div>
                    <label for="occupants" class="mb-1 block text-sm font-medium">Nombre d'occupants</label>
                    <input id="occupants" v-model="form.nb_occupants" type="number" min="1" max="20" :class="champ" />
                    <p v-if="form.errors.nb_occupants" :class="erreur">{{ form.errors.nb_occupants }}</p>
                </div>
                <div>
                    <label for="profession" class="mb-1 block text-sm font-medium">Profession</label>
                    <input id="profession" v-model="form.profession" type="text" maxlength="150" :class="champ" />
                    <p v-if="form.errors.profession" :class="erreur">{{ form.errors.profession }}</p>
                </div>
            </div>

            <Card>
                <CardContent class="space-y-3 p-4">
                    <h2 class="font-medium">Pièces justificatives (facultatif)</h2>
                    <p class="text-xs text-muted-foreground">
                        PDF, JPG ou PNG, 5 Mo maximum chacun, {{ max_documents }} documents au plus. Ils sont stockés de façon privée,
                        visibles uniquement par vous et par le propriétaire du bien, et supprimés après {{ conservation_mois }} mois.
                        N'envoyez que ce qui est utile.
                    </p>
                    <select v-model="form.categorie_document" :class="champ" aria-label="Type de documents">
                        <option value="identite">Pièce d'identité</option>
                        <option value="justificatif_revenus">Justificatif de revenus</option>
                        <option value="autre">Autre</option>
                    </select>
                    <input type="file" multiple accept="application/pdf,image/jpeg,image/png" class="text-sm" @change="choisir" />
                    <p v-for="message in erreursDocuments()" :key="message" :class="erreur">{{ message }}</p>
                </CardContent>
            </Card>

            <label class="flex items-start gap-2 text-sm">
                <input v-model="form.consentement" type="checkbox" class="mt-0.5 size-4" />
                <span>J'accepte que ces informations et documents soient transmis au propriétaire de ce bien.</span>
            </label>
            <p v-if="form.errors.consentement" :class="erreur">{{ form.errors.consentement }}</p>

            <Button type="submit" :disabled="form.processing">Envoyer ma candidature</Button>
        </form>
    </div>
</template>
