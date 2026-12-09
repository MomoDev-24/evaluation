import { StyleSheet, Text, View } from 'react-native'
import { Stack } from 'expo-router'
import { colors, font, spacing } from '@/theme'

/** Écran provisoire : sera remplacé par la connexion puis la liste des tâches. */
export default function HomeScreen() {
  return (
    <View style={styles.container}>
      <Stack.Screen options={{ title: 'Gestion des tâches' }} />
      <Text style={font.title}>Gestion des tâches</Text>
      <Text style={[font.subtitle, styles.subtitle]}>
        API : {process.env.EXPO_PUBLIC_API_URL ?? 'non configurée (voir .env)'}
      </Text>
    </View>
  )
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: spacing.xl,
    backgroundColor: colors.canvas,
  },
  subtitle: { marginTop: spacing.sm, textAlign: 'center' },
})
