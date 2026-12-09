<script setup lang="ts">
import FormField from './FormField.vue'
import { fieldClass } from './field'

defineProps<{
  label: string
  placeholder?: string
  error?: string
  rows?: number
  required?: boolean
  hint?: string
  maxlength?: number
}>()

const model = defineModel<string>({ default: '' })
</script>

<template>
  <FormField v-slot="aria" :label="label" :error="error" :required="required" :hint="hint">
    <textarea
      v-bind="aria"
      v-model="model"
      :rows="rows ?? 5"
      :maxlength="maxlength"
      :placeholder="placeholder"
      :class="[fieldClass(error), 'resize-y py-3']"
    ></textarea>
  </FormField>
</template>
