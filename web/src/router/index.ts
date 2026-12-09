import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AppLayout from '@/layouts/AppLayout.vue'

declare module 'vue-router' {
  interface RouteMeta {
    /** Page réservée aux utilisateurs connectés. */
    requiresAuth?: boolean
    /** Page réservée aux visiteurs non connectés (connexion). */
    guestOnly?: boolean
  }
}

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/LoginView.vue'),
      meta: { guestOnly: true },
    },
    {
      path: '/',
      component: AppLayout,
      meta: { requiresAuth: true },
      children: [
        { path: '', redirect: { name: 'tasks' } },
        {
          path: 'tasks',
          name: 'tasks',
          component: () => import('@/views/TaskListView.vue'),
        },
        {
          path: 'tasks/:id(\\d+)',
          name: 'task',
          component: () => import('@/views/TaskDetailView.vue'),
          props: (route) => ({ id: Number(route.params.id) }),
        },
      ],
    },
    { path: '/:pathMatch(.*)*', redirect: { name: 'tasks' } },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'tasks' }
  }

  if (!to.meta.requiresAuth) {
    return true
  }

  if (!auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  try {
    // Après un rechargement, on a le jeton mais pas encore l'utilisateur.
    await auth.fetchUser()
  } catch {
    // Jeton expiré : le client API a déjà fermé la session.
    // Erreur réseau : on laisse passer, la page affichera son propre message.
    if (!auth.isAuthenticated) {
      return { name: 'login', query: { redirect: to.fullPath } }
    }
  }

  return true
})

export default router
