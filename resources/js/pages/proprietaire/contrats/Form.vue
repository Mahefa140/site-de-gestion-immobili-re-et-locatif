<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

type Valeurs = {
    date_debut: string;
    date_fin?: string | null;
    loyer: number;
    charges: number;
    depot_garantie: number;
    devise: string;
    periodicite: string;
    jour_echeance?: number | null;
    preavis_jours?: number | null;
    conditions_particulieres?: string | null;
};

const props = defineProps<{
    contrat: (Valeurs & { id: number }) | null;
    candidature: { id: number; candidat: string | null; bien: string } | null;
    defauts: Valeurs | null;
}>();

const v: Valeurs | null = props.contrat ?? props.defauts;

const form = useForm({
    date_debut: v?.date_debut ?? '',
    date_fin: v?.date_fin ?? '',
    loyer: v?.loyer ?? '',
    charges: v?.charges ?? 0,
    depot_garantie: v?.depot_garantie ?? 0,
    devise: v?.devise ?? 'MGA',
    periodicite: v?.periodicite ?? 'mensuelle',
    jour_echeance: v?.jour_echeance ?? 5,
    preavis_jours: v?.preavis_jours ?? 30,
    conditions_particulieres: v?.conditions_particulieres ?? '',
});

function envoyer() {
    if (props.contrat) {
        form.put(`/espace-proprietaire/contrats/${props.contrat.id}`);
    } else if (props.candidature) {
        form.post(`/espace-proprietaire/candidatures/${props.candidature.id}/contrat`);
    }
}

const retour = props.contrat
    ? `/espace-proprietaire/contrats/${props.contrat.id}`
    : `/espace-proprietaire/candidatures/${props.candidature?.id}`;

const champ = 'h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring';
const etiquette = 'mb-1 block text-sm font-medium';
const erreur = 'mt-1 text-sm text-destructive';
</script>

<template>
    <Head :title="contrat ? 'Modifier le contrat' : 'Créer le contrat'" />

    <div class="mx-auto w-full max-w-3xl space-y-6 p-4 md:p-6">
        <Link :href="retour" class="text-sm text-muted-foreground hover:underline">← Retour</Link>
        <h1 class="text-2xl font-semibold">{{ contrat ? 'Modifier le brouillon' : 'Créer le contrat de location' }}</h1>

        <Card v-if="candidature">
            <CardContent class="p-4 text-sm">
                <p><span class="text-muted-foreground">Bien :</span> {{ candidature.bien }}</p>
                <p><span class="text-muted-foreground">Locataire :</span> {{ candidature.candidat }}</p>
                <p class="mt-2 text-xs text-muted-foreground">
                    Le contrat est créé en brouillon. Il ne devient actif, et les échéances ne sont générées, qu'à votre activation.
                    Faites valider votre modèle de contrat par un professionnel avant tout usage réel.
                </p>
            </CardContent>
        </Card>

        <form class="space-y-6" @submit.prevent="envoyer">
            <Card>
                <CardContent class="grid gap-4 p-4 sm:grid-cols-2">
                    <div>
                        <label for="debut" :class="etiquette">Début du contrat *</label>
                        <input id="debut" v-model="form.date_debut" type="date" :class="champ" />
                        <p v-if="form.errors.date_debut" :class="erreur">{{ form.errors.date_debut }}</p>
                    </div>
                    <div>
                        <label for="fin" :class="etiquette">Fin du contrat (laisser vide si durée indéterminée)</label>
                        <input id="fin" v-model="form.date_fin" type="date" :class="champ" />
                        <p v-if="form.errors.date_fin" :class="erreur">{{ form.errors.date_fin }}</p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="grid gap-4 p-4 sm:grid-cols-3">
                    <div>
                        <label for="loyer" :class="etiquette">Loyer par période *</label>
                        <input id="loyer" v-model="form.loyer" type="number" min="1" step="0.01" :class="champ" />
                        <p v-if="form.errors.loyer" :class="erreur">{{ form.errors.loyer }}</p>
                    </div>
                    <div>
                        <label for="charges" :class="etiquette">Charges par période</label>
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
                        <label for="jour" :class="etiquette">Jour d'échéance (1 à 28) *</label>
                        <input id="jour" v-model="form.jour_echeance" type="number" min="1" max="28" :class="champ" />
                        <p v-if="form.errors.jour_echeance" :class="erreur">{{ form.errors.jour_echeance }}</p>
                    </div>
                    <div>
                        <label for="preavis" :class="etiquette">Préavis (jours)</label>
                        <input id="preavis" v-model="form.preavis_jours" type="number" min="0" max="365" :class="champ" />
                        <p v-if="form.errors.preavis_jours" :class="erreur">{{ form.errors.preavis_jours }}</p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="p-4">
                    <label for="conditions" :class="etiquette">Conditions particulières</label>
                    <textarea id="conditions" v-model="form.conditions_particulieres" rows="4" maxlength="3000"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                    <p v-if="form.errors.conditions_particulieres" :class="erreur">{{ form.errors.conditions_particulieres }}</p>
                </CardContent>
            </Card>

            <div class="flex gap-3">
                <Button type="submit" :disabled="form.processing">{{ contrat ? 'Enregistrer' : 'Créer le brouillon' }}</Button>
                <Button as-child variant="outline"><Link :href="retour">Annuler</Link></Button>
            </div>
        </form>
    </div>
</template>
