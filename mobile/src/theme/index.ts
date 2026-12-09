/**
 * Thème partagé par tous les écrans : mêmes couleurs que l'application web
 * (bleu indigo, fond gris clair, cartes blanches, pastels des catégories).
 */
export const colors = {
  brand: '#4353FF',
  brandDark: '#3437E0',
  brandSoft: '#EEF0FF',
  canvas: '#F4F5F7',
  surface: '#FFFFFF',
  line: '#E9EAEE',
  ink: '#16181D',
  muted: '#6B7080',
  danger: '#DC2626',
  dangerSoft: '#FEF2F2',
  warning: '#B45309',
  warningSoft: '#FFFBEB',
  pastel: {
    violet: '#B18CF8',
    blue: '#7F9CF5',
    yellow: '#FDC54A',
    pink: '#F27FD8',
  },
} as const

export const spacing = { xs: 4, sm: 8, md: 12, lg: 16, xl: 24, xxl: 32 } as const

export const radius = { sm: 8, md: 12, lg: 16, card: 20, pill: 999 } as const

export const font = {
  title: { fontSize: 24, fontWeight: '700' },
  subtitle: { fontSize: 15, color: '#6B7080' },
  body: { fontSize: 15 },
  small: { fontSize: 13 },
} as const
