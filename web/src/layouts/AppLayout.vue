<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ListChecks, LogOut } from 'lucide-vue-next'
import AppLogo from '@/components/AppLogo.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import UserAvatar from '@/components/ui/UserAvatar.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const loggingOut = ref(false)
const confirmingLogout = ref(false)

const navigation = [{ name: 'tasks', label: 'Tâches', icon: ListChecks }]

async function logout(): Promise<void> {
  loggingOut.value = true
  try {
    await auth.logout()
  } finally {
    loggingOut.value = false
    confirmingLogout.value = false
    router.push({ name: 'login' })
  }
}
</script>

<template>
  <div class="min-h-screen md:flex">
    <!-- Barre latérale : icônes seules sur tablette, complète sur ordinateur -->
    <aside
      class="sticky top-0 hidden h-screen shrink-0 flex-col border-r border-line bg-surface px-3 py-6 md:flex md:w-20 lg:w-64 lg:px-5"
    >
      <div class="px-2">
        <AppLogo class="lg:hidden" compact />
        <AppLogo class="hidden lg:flex" />
      </div>

      <nav class="mt-10 flex flex-col gap-1" aria-label="Navigation principale">
        <p class="mb-2 hidden px-3 text-xs font-medium tracking-wide text-muted uppercase lg:block">
          Menu
        </p>
        <RouterLink
          v-for="item in navigation"
          :key="item.name"
          :to="{ name: item.name }"
          class="group relative flex h-11 items-center justify-center gap-3 rounded-xl px-3 text-sm font-medium text-muted transition hover:bg-canvas hover:text-ink lg:justify-start"
          active-class="!bg-brand-50 !text-brand-700"
          :title="item.label"
        >
          <component :is="item.icon" class="size-5 shrink-0" aria-hidden="true" />
          <span class="hidden lg:inline">{{ item.label }}</span>
        </RouterLink>
      </nav>

      <div
        class="mt-auto flex flex-col items-center gap-3 rounded-2xl p-2 lg:flex-row lg:bg-canvas"
      >
        <UserAvatar
          v-if="auth.user"
          :user="auth.user"
          :title="`${auth.user.name} · ${auth.user.role.label}`"
        />
        <div v-if="auth.user" class="hidden min-w-0 flex-1 lg:block">
          <p class="truncate text-sm font-semibold">{{ auth.user.name }}</p>
          <p class="text-xs text-muted">{{ auth.user.role.label }}</p>
        </div>
        <button
          type="button"
          class="mx-auto flex size-10 items-center justify-center rounded-xl text-muted transition hover:bg-surface hover:text-red-600 disabled:opacity-50 lg:mx-0 lg:size-9"
          :disabled="loggingOut"
          title="Se déconnecter"
          @click="confirmingLogout = true"
        >
          <LogOut class="size-5" aria-hidden="true" />
          <span class="sr-only">Se déconnecter</span>
        </button>
      </div>
    </aside>

    <!-- Barre du haut sur petit écran -->
    <header
      class="flex items-center justify-between border-b border-line bg-surface px-4 py-3 md:hidden"
    >
      <AppLogo />
      <button
        type="button"
        class="flex size-10 items-center justify-center rounded-xl text-muted hover:bg-canvas"
        :disabled="loggingOut"
        @click="confirmingLogout = true"
      >
        <LogOut class="size-5" aria-hidden="true" />
        <span class="sr-only">Se déconnecter</span>
      </button>
    </header>

    <main class="min-w-0 flex-1 p-4 md:p-6 lg:p-8">
      <RouterView />
    </main>

    <ConfirmDialog
      v-model:open="confirmingLogout"
      title="Se déconnecter ?"
      message="Vous devrez saisir à nouveau votre e-mail et votre mot de passe pour revenir."
      confirm-label="Se déconnecter"
      icon="logout"
      :loading="loggingOut"
      @confirm="logout"
    />
  </div>
</template>
