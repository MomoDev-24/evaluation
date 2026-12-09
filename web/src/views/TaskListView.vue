<script setup lang="ts">
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <section class="rounded-card bg-surface p-6">
    <h1 class="text-2xl font-bold tracking-tight">Tâches</h1>
    <p class="mt-1 text-sm text-muted">
      Bonjour {{ auth.user?.name ?? '' }} — la liste arrive à l'étape 3.
    </p>
  </section>
</template>
