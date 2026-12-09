/**
 * Types des réponses de l'API Laravel (voir docs/03-endpoints.md).
 * Mêmes formes que côté web : l'API est commune aux deux clients.
 */

export type TaskStatus = 'todo' | 'in_progress' | 'done'
export type TaskPriority = 'low' | 'normal' | 'high'
export type UserRole = 'admin' | 'member'

/** Valeur d'énumération renvoyée par l'API avec son libellé français. */
export interface Labelled<T extends string> {
  value: T
  label: string
}

export interface User {
  id: number
  name: string
  email: string
}

export interface CurrentUser extends User {
  role: Labelled<UserRole>
}

export interface UserSummary {
  id: number
  name: string
}

export interface Category {
  id: number
  name: string
  color: string | null
}

export interface TaskComment {
  id: number
  body: string
  author: UserSummary
  created_at: string
}

export interface TaskPermissions {
  update: boolean
  delete: boolean
  change_status: boolean
  comment: boolean
}

export interface Task {
  id: number
  title: string
  description: string | null
  due_date: string | null
  priority: Labelled<TaskPriority>
  status: Labelled<TaskStatus>
  category: Category
  creator: UserSummary
  assignee: UserSummary | null
  comments_count: number
  comments?: TaskComment[]
  can: TaskPermissions
  created_at: string
  updated_at: string
}

/** Enveloppe { data } des API Resources. */
export interface Resource<T> {
  data: T
}

/** Liste paginée Laravel. */
export interface Paginated<T> {
  data: T[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
    from: number | null
    to: number | null
  }
}

export interface LoginResponse {
  token: string
  user: CurrentUser
}
