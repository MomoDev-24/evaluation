/** Classes communes à tous les champs de saisie (input, select, textarea). */
export function fieldClass(error?: string): string[] {
  return [
    'w-full rounded-xl border bg-surface px-3.5 text-sm text-ink transition placeholder:text-muted/70',
    'focus:border-brand-500 focus:ring-4 focus:ring-brand-100 focus:outline-none',
    'disabled:cursor-not-allowed disabled:bg-canvas',
    error ? 'border-red-400' : 'border-line',
  ]
}
