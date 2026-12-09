import * as SecureStore from 'expo-secure-store'

/**
 * Stockage du jeton Sanctum dans le trousseau sécurisé du téléphone
 * (Keychain sur iOS, Keystore chiffré sur Android) via expo-secure-store.
 * Le jeton n'est jamais écrit en clair dans AsyncStorage.
 */
const TOKEN_KEY = 'taches.token'

export const tokenStorage = {
  get(): Promise<string | null> {
    return SecureStore.getItemAsync(TOKEN_KEY)
  },

  set(token: string): Promise<void> {
    return SecureStore.setItemAsync(TOKEN_KEY, token)
  },

  clear(): Promise<void> {
    return SecureStore.deleteItemAsync(TOKEN_KEY)
  },
}
