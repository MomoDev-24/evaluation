import type { TaskPriority, TaskStatus } from '@/types/api'

/**
 * Libellés et couleurs d'affichage des statuts et priorités.
 * L'API renvoie aussi les libellés, mais les filtres et menus en ont besoin
 * avant d'avoir reçu la moindre tâche.
 */
export const STATUSES: { value: TaskStatus; label: string; badge: string; dot: string }[] = [
  { value: 'todo', label: 'À faire', badge: 'bg-sky-100 text-sky-700', dot: 'bg-sky-500' },
  {
    value: 'in_progress',
    label: 'En cours',
    badge: 'bg-emerald-100 text-emerald-700',
    dot: 'bg-emerald-500',
  },
  {
    value: 'done',
    label: 'Terminée',
    badge: 'bg-violet-100 text-violet-700',
    dot: 'bg-violet-500',
  },
]

export const PRIORITIES: { value: TaskPriority; label: string; tone: string }[] = [
  { value: 'high', label: 'Haute', tone: 'text-orange-600' },
  { value: 'normal', label: 'Normale', tone: 'text-muted' },
  { value: 'low', label: 'Basse', tone: 'text-muted/70' },
]

export const statusMeta = (value: TaskStatus) => STATUSES.find((s) => s.value === value)!
export const priorityMeta = (value: TaskPriority) => PRIORITIES.find((p) => p.value === value)!
