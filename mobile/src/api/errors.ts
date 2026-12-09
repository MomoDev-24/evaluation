import axios from 'axios'

/** Erreur API normalisée, prête à être affichée. */
export interface ApiError {
  status: number | null
  /** Vrai si le serveur n'a pas pu être joint (réseau, adresse de l'API). */
  network: boolean
  message: string
  /** Erreurs de validation 422, par champ (premier message uniquement). */
  fields: Record<string, string>
}

export function toApiError(error: unknown): ApiError {
  if (!axios.isAxiosError(error)) {
    return { status: null, network: false, message: 'Une erreur inattendue est survenue.', fields: {} }
  }

  if (!error.response) {
    return {
      status: null,
      network: true,
      message: 'Impossible de joindre le serveur. Vérifiez votre connexion internet.',
      fields: {},
    }
  }

  const { status, data } = error.response as {
    status: number
    data?: { message?: string; errors?: Record<string, string[]> }
  }

  const fields = Object.fromEntries(
    Object.entries(data?.errors ?? {}).map(([field, messages]) => [field, messages[0] ?? '']),
  )

  return { status, network: false, message: data?.message ?? defaultMessage(status), fields }
}

function defaultMessage(status: number): string {
  if (status === 403) return "Vous n'avez pas le droit d'effectuer cette action."
  if (status === 404) return 'Ressource introuvable.'
  if (status === 429) return 'Trop de tentatives. Réessayez dans un instant.'
  if (status >= 500) return 'Le serveur a rencontré une erreur. Réessayez plus tard.'
  return 'La requête a échoué.'
}
