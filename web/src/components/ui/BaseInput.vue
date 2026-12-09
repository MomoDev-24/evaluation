<script setup lang="ts">
import { useId } from 'vue'

defineProps<{
  label: string
  type?: string
  placeholder?: string
  autocomplete?: string
  /** Message d'erreur de validation affiché sous le champ. */
  error?: string
  required?: boolean
}>()

const model = defineModel<string>({ default: '' })
const id = useId()
</script>

<template>
  <div class="flex flex-col gap-1.5">
    <label :for="id" class="text-sm font-medium text-ink">{{ label }}</label>
    <input
      :id="id"
      v-model="model"
      :type="type ?? 'text'"
      :placeholder="placeholder"
      :autocomplete="autocomplete"
      :required="required"
      :aria-invalid="!!error"
      :aria-describedby="error ? `${id}-error` : undefined"
      class="h-11 rounded-xl border bg-surface px-3.5 text-sm text-ink placeholder:text-muted/70 transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100 focus:outline-none"
      :class="error ? 'border-red-400' : 'border-line'"
    />
    <p v-if="error" :id="`${id}-error`" class="text-xs text-red-600">{{ error }}</p>
  </div>
</template>
