import { ref } from 'vue'
import { defineStore } from 'pinia'
import { referenceApi } from '@/api/reference'
import type { Category, User } from '@/types/api'

/**
 * Catégories et utilisateurs : chargés une seule fois puis partagés par
 * les filtres de la liste, le formulaire et le détail.
 */
export const useReferenceStore = defineStore('reference', () => {
  const categories = ref<Category[]>([])
  const users = ref<User[]>([])
  let loading: Promise<void> | null = null

  /** Idempotent : plusieurs appels simultanés partagent la même requête. */
  function load(): Promise<void> {
    loading ??= Promise.all([referenceApi.categories(), referenceApi.users()])
      .then(([loadedCategories, loadedUsers]) => {
        categories.value = loadedCategories
        users.value = loadedUsers
      })
      .catch((error) => {
        loading = null // permet de réessayer
        throw error
      })

    return loading
  }

  /** À appeler à la déconnexion : un autre compte peut se connecter ensuite. */
  function reset(): void {
    categories.value = []
    users.value = []
    loading = null
  }

  return { categories, users, load, reset }
})
