<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });

const props = defineProps<{
    telephone: string | null;
    adresse: string | null;
    demande_le: string | null;
    succes: string | null;
}>();

const form = useForm({
    telephone: props.telephone ?? '',
    adresse: props.adresse ?? '',
    conditions: false,
});

function envoyer() {
    form.post('/devenir-proprietaire', { preserveScroll: true });
}

function dateFr(valeur: string): string {
    return new Date(valeur.replace(' ', 'T')).toLocaleDateString('fr-FR', { dateStyle: 'long' });
}

const champ =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Head title="Devenir propriétaire" />

    <div class="mx-auto max-w-xl space-y-6">
        <h1 class="text-2xl font-semibold">Devenir propriétaire</h1>

        <p v-if="succes" class="rounded-md border border-green-600/30 bg-green-600/10 p-3 text-sm" role="status">{{ succes }}</p>

        <Card v-if="demande_le">
            <CardContent class="space-y-2 p-5 text-sm">
                <p class="font-medium">Votre demande est en cours d'examen.</p>
                <p class="text-muted-foreground">
                    Envoyée le {{ dateFr(demande_le) }}. Un administrateur la valide avant que vous puissiez publier des biens.
                    Vous serez prévenu dès que ce sera fait.
                </p>
            </CardContent>
        </Card>

        <Card v-else>
            <CardContent class="p-5">
                <p class="mb-4 text-sm text-muted-foreground">
                    Un compte propriétaire permet de publier vos biens, de recevoir les demandes de visite et de suivre vos locations.
                    Votre demande est examinée par un administrateur avant activation.
                </p>

                <form class="space-y-4" @submit.prevent="envoyer">
                    <div>
                        <label for="telephone" class="mb-1 block text-sm font-medium">Téléphone *</label>
                        <input id="telephone" v-model="form.telephone" type="tel" maxlength="30" autocomplete="tel" :class="champ" />
                        <p v-if="form.errors.telephone" class="mt-1 text-sm text-destructive">{{ form.errors.telephone }}</p>
                    </div>
                    <div>
                        <label for="adresse" class="mb-1 block text-sm font-medium">Adresse</label>
                        <input id="adresse" v-model="form.adresse" type="text" maxlength="255" autocomplete="street-address" :class="champ" />
                        <p v-if="form.errors.adresse" class="mt-1 text-sm text-destructive">{{ form.errors.adresse }}</p>
                    </div>
                    <label class="flex items-start gap-2 text-sm">
                        <input v-model="form.conditions" type="checkbox" class="mt-0.5 size-4" />
                        <span>Je m'engage à publier des informations exactes sur mes biens et à en être le propriétaire ou le mandataire.</span>
                    </label>
                    <p v-if="form.errors.conditions" class="text-sm text-destructive">{{ form.errors.conditions }}</p>

                    <Button type="submit" :disabled="form.processing">Envoyer ma demande</Button>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
