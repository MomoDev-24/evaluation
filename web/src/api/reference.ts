import { api } from './client'
import type { Category, Resource, User } from '@/types/api'

/** Données de référence : catégories et utilisateurs (pour l'assignation). */
export const referenceApi = {
  async categories(): Promise<Category[]> {
    const { data } = await api.get<Resource<Category[]>>('/categories')
    return data.data
  },

  async users(): Promise<User[]> {
    const { data } = await api.get<Resource<User[]>>('/users')
    return data.data
  },
}
