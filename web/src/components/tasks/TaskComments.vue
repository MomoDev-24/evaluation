<script setup lang="ts">
import { computed, ref } from 'vue'
import { MessageSquare, Send } from 'lucide-vue-next'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseTextarea from '@/components/ui/BaseTextarea.vue'
import UserAvatar from '@/components/ui/UserAvatar.vue'
import { tasksApi } from '@/api/tasks'
import { toApiError } from '@/api/errors'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toasts'
import { formatDateTime, formatRelative } from '@/utils/format'
import type { TaskComment } from '@/types/api'

/**
 * Fil de commentaires d'une tâche, du plus ancien au plus récent,
 * et formulaire d'ajout si l'API l'autorise (can.comment).
 */
const props = defineProps<{
  taskId: number
  comments: TaskComment[]
  canComment: boolean
}>()

const emit = defineEmits<{
  added: [comment: TaskComment]
  /** 403 ou 404 : la tâche n'est plus accessible. */
  stale: []
}>()

const MAX_LENGTH = 5000

const auth = useAuthStore()
const toasts = useToastStore()

const body = ref('')
const sending = ref(false)
const error = ref<string | undefined>()

const remaining = computed(() => MAX_LENGTH - body.value.length)

async function submit(): Promise<void> {
  const text = body.value.trim()
  if (!text) {
    error.value = 'Le commentaire ne peut pas être vide.'
    return
  }

  sending.value = true
  error.value = undefined
  try {
    const comment = await tasksApi.addComment(props.taskId, text)
    body.value = ''
    emit('added', comment)
  } catch (e) {
    const apiError = toApiError(e)
    if (apiError.status === 403 || apiError.status === 404) {
      toasts.error(apiError.message)
      emit('stale')
      return
    }
    error.value = apiError.fields.body ?? apiError.message
  } finally {
    sending.value = false
  }
}

/** Ctrl + Entrée (ou Cmd + Entrée) envoie le commentaire. */
function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
    event.preventDefault()
    submit()
  }
}
</script>

<template>
  <section aria-labelledby="comments-title">
    <h2 id="comments-title" class="flex items-center gap-2 text-base font-semibold">
      Commentaires
      <span class="rounded-full bg-canvas px-2 py-0.5 text-xs font-semibold text-muted">
        {{ comments.length }}
      </span>
    </h2>

    <div
      v-if="!comments.length"
      class="mt-4 flex flex-col items-center gap-2 rounded-2xl border border-dashed border-line px-4 py-8 text-center"
    >
      <MessageSquare class="size-6 text-muted" aria-hidden="true" />
      <p class="text-sm text-muted">Aucun commentaire pour le moment.</p>
    </div>

    <ol v-else class="mt-4 flex flex-col gap-4">
      <li v-for="comment in comments" :key="comment.id" class="flex gap-3">
        <UserAvatar :user="comment.author" size="sm" class="mt-0.5" />
        <div class="min-w-0 flex-1 rounded-2xl rounded-tl-md bg-canvas px-4 py-3">
          <p class="flex flex-wrap items-baseline gap-x-2 text-sm">
            <span class="font-semibold">
              {{ comment.author.name }}
              <span v-if="comment.author.id === auth.user?.id" class="font-normal text-muted">
                (vous)
              </span>
            </span>
            <time
              :datetime="comment.created_at"
              :title="formatDateTime(comment.created_at)"
              class="text-xs text-muted"
            >
              {{ formatRelative(comment.created_at) }}
            </time>
          </p>
          <p class="mt-1 text-sm break-words whitespace-pre-line text-ink">{{ comment.body }}</p>
        </div>
      </li>
    </ol>

    <form v-if="canComment" class="mt-6" novalidate @submit.prevent="submit">
      <BaseTextarea
        v-model="body"
        label="Ajouter un commentaire"
        placeholder="Écrivez votre commentaire… (Ctrl + Entrée pour envoyer)"
        :rows="3"
        :maxlength="MAX_LENGTH"
        :hint="remaining < 500 ? `${remaining} caractères restants` : undefined"
        :error="error"
        @keydown="onKeydown"
      />
      <div class="mt-3 flex justify-end">
        <BaseButton type="submit" :loading="sending" :disabled="!body.trim()">
          <Send v-if="!sending" class="size-4" aria-hidden="true" />
          Envoyer
        </BaseButton>
      </div>
    </form>
    <p v-else class="mt-6 text-sm text-muted">Vous ne pouvez pas commenter cette tâche.</p>
  </section>
</template>
