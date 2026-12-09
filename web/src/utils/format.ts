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

const dateTimeFormatter = new Intl.DateTimeFormat('fr-FR', {
  day: 'numeric',
  month: 'short',
  year: 'numeric',
  hour: '2-digit',
  minute: '2-digit',
})

/** "2026-12-09T14:05:00+00:00" → "9 déc. 2026, 15:05" (heure locale) */
export function formatDateTime(value: string): string {
  return dateTimeFormatter.format(new Date(value))
}

const relativeFormatter = new Intl.RelativeTimeFormat('fr-FR', { numeric: 'auto' })

/** Date relative courte : "à l'instant", "il y a 5 minutes", "hier"… puis la date. */
export function formatRelative(value: string, now: Date = new Date()): string {
  const seconds = Math.round((new Date(value).getTime() - now.getTime()) / 1000)
  const abs = Math.abs(seconds)
  if (abs < 45) return "à l'instant"
  if (abs < 3600) return relativeFormatter.format(Math.round(seconds / 60), 'minute')
  if (abs < 86400) return relativeFormatter.format(Math.round(seconds / 3600), 'hour')
  if (abs < 7 * 86400) return relativeFormatter.format(Math.round(seconds / 86400), 'day')
  return formatDateTime(value)
}

/** Vrai si la date limite est passée (aujourd'hui n'est pas en retard). */
export function isOverdue(value: string | null): boolean {
  if (!value) return false
  const today = new Date()
  today.setHours(0, 0, 0, 0)
  return parseDay(value) < today
}
