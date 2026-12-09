import axios from 'axios'

/**
 * Client HTTP unique de l'application mobile : tous les appels passent par lui.
 *
 * - l'URL de l'API vient de EXPO_PUBLIC_API_URL (voir .env.example et le README) ;
 * - le jeton Sanctum est ajouté à chaque requête ;
 * - un 401 sur une requête authentifiée (jeton expiré ou révoqué) est signalé
 *   au gestionnaire enregistré par la session, qui ramène à la connexion.
 */
const baseURL = process.env.EXPO_PUBLIC_API_URL

if (!baseURL) {
  console.warn('EXPO_PUBLIC_API_URL est vide : copiez mobile/.env.example en mobile/.env.')
}

export const api = axios.create({
  baseURL,
  headers: { Accept: 'application/json' },
  timeout: 15000,
})

let token: string | null = null
let onUnauthorized: (() => void) | null = null

export function setAuthToken(value: string | null): void {
  token = value
}

export function setUnauthorizedHandler(handler: (() => void) | null): void {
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
    if (axios.isAxiosError(error) && error.response?.status === 401 && token) {
      onUnauthorized?.()
    }
    return Promise.reject(error)
  },
)
