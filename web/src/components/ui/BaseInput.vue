<script setup lang="ts">
import { computed, useAttrs } from 'vue'
import FormField from './FormField.vue'
import { fieldClass } from './field'

/**
 * Champ texte. La classe s'applique au bloc (mise en page) ; les autres
 * attributs non déclarés (min, maxlength…) vont sur l'input.
 */
defineOptions({ inheritAttrs: false })

defineProps<{
  label: string
  type?: string
  placeholder?: string
  autocomplete?: string
  /** Message d'erreur de validation affiché sous le champ. */
  error?: string
  required?: boolean
  hint?: string
}>()

const model = defineModel<string>({ default: '' })

const attrs = useAttrs()
const inputAttrs = computed(() =>
  Object.fromEntries(Object.entries(attrs).filter(([key]) => key !== 'class')),
)
</script>

<template>
  <FormField
    v-slot="aria"
    :class="attrs.class"
    :label="label"
    :error="error"
    :required="required"
    :hint="hint"
  >
    <input
      v-bind="{ ...inputAttrs, ...aria }"
      v-model="model"
      :type="type ?? 'text'"
      :placeholder="placeholder"
      :autocomplete="autocomplete"
      :class="[fieldClass(error), 'h-11']"
    />
  </FormField>
</template>
