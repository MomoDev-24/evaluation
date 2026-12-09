<script setup lang="ts" generic="T extends string | number">
import { ChevronDown } from 'lucide-vue-next'
import FormField from './FormField.vue'
import { fieldClass } from './field'

/** Liste déroulante native (accessible et pratique sur tablette). */
defineProps<{
  label: string
  options: { value: T; label: string }[]
  /** Option vide affichée en premier (ex. « Non assignée »), valeur null. */
  placeholder?: string
  error?: string
  required?: boolean
  disabled?: boolean
}>()

const model = defineModel<T | null>({ default: null })
</script>

<template>
  <FormField v-slot="aria" :label="label" :error="error" :required="required">
    <div class="relative">
      <select
        v-bind="aria"
        v-model="model"
        :disabled="disabled"
        :class="[fieldClass(error), 'h-11 appearance-none pr-10']"
      >
        <option v-if="placeholder !== undefined" :value="null">{{ placeholder }}</option>
        <option v-for="option in options" :key="option.value" :value="option.value">
          {{ option.label }}
        </option>
      </select>
      <ChevronDown
        class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-muted"
        aria-hidden="true"
      />
    </div>
  </FormField>
</template>
