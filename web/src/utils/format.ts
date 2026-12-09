const dateFormatter = new Intl.DateTimeFormat('fr-FR', {
  day: 'numeric',
  month: 'short',
  year: 'numeric',
})

/** Convertit une date "AAAA-MM-JJ" en date locale (sans décalage de fuseau). */
function parseDay(value: string): Date {
  const [year, month, day] = value.split('-').map(Number)
  return new Date(year!, month! - 1, day!)
}

/** "2026-12-20" → "20 déc. 2026" */
export function formatDay(value: string | null): string {
  return value ? dateFormatter.format(parseDay(value)) : '—'
}

/** Vrai si la date limite est passée (aujourd'hui n'est pas en retard). */
export function isOverdue(value: string | null): boolean {
  if (!value) return false
  const today = new Date()
  today.setHours(0, 0, 0, 0)
  return parseDay(value) < today
}
