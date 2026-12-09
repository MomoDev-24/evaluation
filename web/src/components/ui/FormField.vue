<script setup lang="ts">
import { useId } from 'vue'

/**
 * Enveloppe d'un champ : libellé, astérisque si obligatoire et message d'erreur.
 * Le champ lui-même est fourni par le slot, qui reçoit l'id et les attributs ARIA.
 */
const props = defineProps<{
  label: string
  error?: string
  required?: boolean
  hint?: string
}>()

const id = useId()
const errorId = `${id}-error`

const aria = () => ({
  id,
  'aria-invalid': props.error ? true : undefined,
  'aria-describedby': props.error ? errorId : undefined,
  'aria-required': props.required || undefined,
})
</script>

<template>
  <div class="flex flex-col gap-1.5">
    <div class="flex items-baseline justify-between gap-2">
      <label :for="id" class="text-sm font-medium text-ink">
        {{ label }}
        <span v-if="required" class="text-red-500" aria-hidden="true">*</span>
      </label>
      <span v-if="hint" class="text-xs text-muted">{{ hint }}</span>
    </div>
    <slot v-bind="aria()" />
    <p v-if="error" :id="errorId" class="text-xs text-red-600">{{ error }}</p>
  </div>
</template>
