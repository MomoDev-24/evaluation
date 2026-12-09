<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { CircleAlert, Clock } from 'lucide-vue-next'
import AppLogo from '@/components/AppLogo.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import { toApiError, type ApiError } from '@/api/errors'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const form = reactive({ email: '', password: '' })
const submitting = ref(false)
const error = ref<ApiError | null>(null)

async function submit(): Promise<void> {
  submitting.value = true
  error.value = null

  try {
    await auth.login(form)
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/tasks'
    // N'accepte qu'un chemin interne, pour éviter une redirection vers un autre site.
    router.replace(redirect.startsWith('/') && !redirect.startsWith('//') ? redirect : '/tasks')
  } catch (e) {
    error.value = toApiError(e)
  } finally {
    submitting.value = false
  }
}

// Aperçu décoratif du panneau de gauche.
const previewCards = [
  { title: 'Préparer la démo client', status: 'À faire', color: 'bg-pastel-blue' },
  { title: 'Refondre la page de connexion', status: 'En cours', color: 'bg-pastel-violet' },
  { title: 'Créer les visuels réseaux sociaux', status: 'En cours', color: 'bg-pastel-pink' },
  { title: 'Mettre à jour la FAQ', status: 'Terminée', color: 'bg-pastel-yellow' },
]
</script>

<template>
  <div class="flex min-h-screen">
    <!-- Panneau de présentation (ordinateur uniquement) -->
    <section
      class="relative hidden w-1/2 flex-col justify-between overflow-hidden bg-brand-600 p-12 text-white lg:flex"
      aria-hidden="true"
    >
      <div class="absolute -top-32 -right-32 size-96 rounded-full bg-brand-400/40 blur-3xl"></div>
      <div
        class="absolute -bottom-40 -left-24 size-96 rounded-full bg-pastel-pink/30 blur-3xl"
      ></div>

      <AppLogo inverted class="relative" />

      <div class="relative grid max-w-md grid-cols-2 gap-4">
        <div
          v-for="(card, index) in previewCards"
          :key="card.title"
          class="rounded-card p-4 text-ink shadow-xl shadow-brand-900/20"
          :class="[card.color, index % 2 === 1 ? 'translate-y-6' : '']"
        >
          <p class="text-xs font-medium opacity-70">{{ card.status }}</p>
          <p class="mt-1 text-sm leading-snug font-semibold">{{ card.title }}</p>
          <div class="mt-4 h-1.5 rounded-full bg-white/50"></div>
        </div>
      </div>

      <div class="relative max-w-md">
        <h2 class="text-3xl leading-tight font-bold">Créez, assignez et suivez vos tâches.</h2>
        <p class="mt-3 text-brand-100">
          Toute l'équipe au même endroit, depuis un navigateur comme depuis un téléphone.
        </p>
      </div>
    </section>

    <!-- Formulaire -->
    <section class="flex flex-1 items-center justify-center p-6">
      <div class="w-full max-w-sm">
        <AppLogo class="mb-10 lg:hidden" />

        <h1 class="text-2xl font-bold tracking-tight">Connexion</h1>
        <p class="mt-1 text-sm text-muted">Connectez-vous pour accéder à vos tâches.</p>

        <div
          v-if="auth.sessionExpired && !error"
          class="mt-6 flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800"
          role="status"
        >
          <Clock class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
          Votre session a expiré. Reconnectez-vous pour continuer.
        </div>

        <div
          v-if="error && !Object.keys(error.fields).length"
          class="mt-6 flex gap-3 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700"
          role="alert"
        >
          <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
          {{ error.message }}
        </div>

        <form class="mt-8 flex flex-col gap-5" novalidate @submit.prevent="submit">
          <BaseInput
            v-model="form.email"
            label="Adresse e-mail"
            type="email"
            autocomplete="email"
            placeholder="nom@exemple.com"
            required
            :error="error?.fields.email"
          />
          <BaseInput
            v-model="form.password"
            label="Mot de passe"
            type="password"
            autocomplete="current-password"
            placeholder="••••••••"
            required
            :error="error?.fields.password"
          />
          <BaseButton type="submit" block :loading="submitting" class="mt-2">
            Se connecter
          </BaseButton>
        </form>
      </div>
    </section>
  </div>
</template>
