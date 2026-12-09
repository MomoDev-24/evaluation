import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { authApi, type Credentials } from '@/api/auth'
import { setAuthToken } from '@/api/client'
import type { CurrentUser } from '@/types/api'
import { useReferenceStore } from './reference'
import { useTasksStore } from './tasks'

const TOKEN_KEY = 'taches.token'

/**
 * Session de l'utilisateur : jeton, utilisateur connecté et actions de connexion.
 *
 * Le jeton est gardé dans localStorage pour survivre à un rechargement de page
 * (choix et limites expliqués dans le README).
 */
export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(localStorage.getItem(TOKEN_KEY))
  const user = ref<CurrentUser | null>(null)
  /** Vrai quand la session vient d'expirer : l'écran de connexion l'explique. */
  const sessionExpired = ref(false)

  setAuthToken(token.value)

  const isAuthenticated = computed(() => token.value !== null)
  const isAdmin = computed(() => user.value?.role.value === 'admin')

  function setSession(newToken: string | null, newUser: CurrentUser | null): void {
    token.value = newToken
    user.value = newUser
    setAuthToken(newToken)

    if (newToken) {
      localStorage.setItem(TOKEN_KEY, newToken)
    } else {
      localStorage.removeItem(TOKEN_KEY)
      // Fin de session : on oublie les données de l'utilisateur précédent.
      useTasksStore().reset()
      useReferenceStore().reset()
    }
  }

  async function login(credentials: Credentials): Promise<void> {
    const response = await authApi.login(credentials)
    sessionExpired.value = false
    setSession(response.token, response.user)
  }

  /** Charge l'utilisateur à partir d'un jeton déjà présent (rechargement de page). */
  async function fetchUser(): Promise<void> {
    if (token.value && !user.value) {
      user.value = await authApi.me()
    }
  }

  async function logout(): Promise<void> {
    try {
      await authApi.logout()
    } finally {
      // Même si l'appel échoue (réseau), la session locale est fermée.
      setSession(null, null)
    }
  }

  /** Appelé par le client API sur un 401. */
  function expire(): void {
    sessionExpired.value = true
    setSession(null, null)
  }

  return { token, user, sessionExpired, isAuthenticated, isAdmin, login, fetchUser, logout, expire }
})
