<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { CircleAlert } from 'lucide-vue-next'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import BaseTextarea from '@/components/ui/BaseTextarea.vue'
import SlideOver from '@/components/ui/SlideOver.vue'
import type { TaskPayload } from '@/api/tasks'
import { toApiError, type ApiError } from '@/api/errors'
import { PRIORITIES, STATUSES } from '@/constants/tasks'
import { useReferenceStore } from '@/stores/reference'
import { useTasksStore } from '@/stores/tasks'
import { useToastStore } from '@/stores/toasts'
import type { Task, TaskPriority, TaskStatus } from '@/types/api'

/**
 * Panneau de création (task = null) ou de modification d'une tâche.
 * La validation de référence est celle de l'API : ses erreurs 422 s'affichent
 * sous chaque champ. Un contrôle minimal côté client évite un aller-retour inutile.
 */
const props = defineProps<{ task: Task | null }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{
  saved: [task: Task]
  /** 403 ou 404 : la tâche a été supprimée ou les droits ont changé. */
  stale: []
}>()

const tasks = useTasksStore()
const reference = useReferenceStore()
const toasts = useToastStore()

const isEdit = computed(() => props.task !== null)

interface FormState {
  title: string
  description: string
  due_date: string
  priority: TaskPriority
  status: TaskStatus
  category_id: number | null
  assignee_id: number | null
}

const form = reactive<FormState>(blankForm())
const saving = ref(false)
const error = ref<ApiError | null>(null)

function blankForm(): FormState {
  return {
    title: '',
    description: '',
    due_date: '',
    priority: 'normal',
    status: 'todo',
    category_id: null,
    assignee_id: null,
  }
}

function fromTask(task: Task): FormState {
  return {
    title: task.title,
    description: task.description ?? '',
    due_date: task.due_date ?? '',
    priority: task.priority.value,
    status: task.status.value,
    category_id: task.category.id,
    assignee_id: task.assignee?.id ?? null,
  }
}

// À chaque ouverture : formulaire vierge ou pré-rempli, erreurs effacées.
watch(open, (isOpen) => {
  if (!isOpen) return
  Object.assign(form, props.task ? fromTask(props.task) : blankForm())
  error.value = null
  reference
    .load()
    .catch(() => toasts.error('Impossible de charger les catégories et utilisateurs.'))
})

/** Date du jour au format AAAA-MM-JJ, borne minimale à la création. */
const today = computed(() => {
  const now = new Date()
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`
})

const categoryOptions = computed(() =>
  reference.categories.map((c) => ({ value: c.id, label: c.name })),
)
const userOptions = computed(() => reference.users.map((u) => ({ value: u.id, label: u.name })))
const priorityOptions = PRIORITIES.map((p) => ({ value: p.value, label: p.label }))
const statusOptions = STATUSES.map((s) => ({ value: s.value, label: s.label }))

function clientErrors(): Record<string, string> {
  const fields: Record<string, string> = {}
  if (!form.title.trim()) fields.title = 'Le titre est obligatoire.'
  if (form.category_id === null) fields.category_id = 'La catégorie est obligatoire.'
  return fields
}

async function submit(): Promise<void> {
  const fields = clientErrors()
  if (Object.keys(fields).length) {
    error.value = { status: 422, message: 'Le formulaire contient des erreurs.', fields }
    return
  }

  const payload: TaskPayload = {
    title: form.title.trim(),
    description: form.description.trim() || null,
    due_date: form.due_date || null,
    priority: form.priority,
    category_id: form.category_id,
    assignee_id: form.assignee_id,
    ...(isEdit.value ? { status: form.status } : {}),
  }

  saving.value = true
  error.value = null

  try {
    const saved = props.task
      ? await tasks.update(props.task.id, payload)
      : await tasks.create(payload)

    toasts.success(isEdit.value ? 'Tâche modifiée.' : 'Tâche créée.')
    open.value = false
    emit('saved', saved)
  } catch (e) {
    const apiError = toApiError(e)

    // Droits retirés ou tâche supprimée entre-temps : inutile de rester sur le formulaire.
    if (apiError.status === 403 || apiError.status === 404) {
      toasts.error(apiError.message)
      open.value = false
      tasks.fetch()
      emit('stale')
      return
    }
    error.value = apiError
  } finally {
    saving.value = false
  }
}

const fieldError = (name: string) => error.value?.fields[name]
const hasGeneralError = computed(
  () => error.value !== null && Object.keys(error.value.fields).length === 0,
)
</script>

<template>
  <SlideOver
    v-model:open="open"
    :title="isEdit ? 'Modifier la tâche' : 'Nouvelle tâche'"
    :description="
      isEdit
        ? 'Mettez à jour les informations de la tâche.'
        : 'Remplissez les champs pour la créer.'
    "
    :busy="saving"
  >
    <div
      v-if="hasGeneralError"
      class="mb-5 flex gap-3 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700"
      role="alert"
    >
      <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
      {{ error?.message }}
    </div>

    <form id="task-form" class="grid gap-5 sm:grid-cols-2" novalidate @submit.prevent="submit">
      <BaseInput
        v-model="form.title"
        class="sm:col-span-2"
        label="Titre"
        placeholder="Ex. Préparer la démo client"
        maxlength="255"
        required
        :hint="`${form.title.length} / 255`"
        :error="fieldError('title')"
      />

      <BaseSelect
        v-model="form.category_id"
        label="Catégorie"
        placeholder="Choisir une catégorie"
        :options="categoryOptions"
        required
        :error="fieldError('category_id')"
      />

      <BaseSelect
        v-model="form.priority"
        label="Priorité"
        :options="priorityOptions"
        :error="fieldError('priority')"
      />

      <BaseInput
        v-model="form.due_date"
        label="Date limite"
        type="date"
        :min="isEdit ? undefined : today"
        :error="fieldError('due_date')"
      />

      <BaseSelect
        v-model="form.assignee_id"
        label="Assigner à"
        placeholder="Non assignée"
        :options="userOptions"
        :error="fieldError('assignee_id')"
      />

      <BaseSelect
        v-if="isEdit"
        v-model="form.status"
        label="Statut"
        :options="statusOptions"
        :error="fieldError('status')"
      />

      <BaseTextarea
        v-model="form.description"
        class="sm:col-span-2"
        label="Description"
        placeholder="Quelques mots pour décrire la tâche…"
        :error="fieldError('description')"
      />
    </form>

    <template #footer>
      <div class="grid grid-cols-2 gap-3">
        <BaseButton variant="secondary" :disabled="saving" @click="open = false">
          Annuler
        </BaseButton>
        <BaseButton type="submit" form="task-form" :loading="saving">
          {{ isEdit ? 'Enregistrer' : 'Créer la tâche' }}
        </BaseButton>
      </div>
    </template>
  </SlideOver>
</template>
