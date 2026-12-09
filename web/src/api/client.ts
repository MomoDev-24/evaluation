import axios from 'axios'

/**
 * Client HTTP unique de l'application : tous les appels à l'API passent par lui.
 *
 * - ajoute le jeton Sanctum à chaque requête ;
 * - signale un 401 (jeton expiré ou révoqué) au gestionnaire enregistré par
 *   le store d'authentification, qui ramène à l'écran de connexion.
 *
 * Le client ne dépend pas de Pinia : le store lui fournit le jeton et le
 * gestionnaire, ce qui évite une dépendance circulaire.
 */
export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  headers: { Accept: 'application/json' },
  timeout: 15000,
})

let token: string | null = null
let onUnauthorized: (() => void) | null = null

export function setAuthToken(value: string | null): void {
  token = value
}

export function setUnauthorizedHandler(handler: () => void): void {
  onUnauthorized = handler
}

api.interceptors.request.use((config) => {
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    // Un 401 sur une requête authentifiée = session expirée ou révoquée.
    if (axios.isAxiosError(error) && error.response?.status === 401 && token) {
      onUnauthorized?.()
    }
    return Promise.reject(error)
  },
)
