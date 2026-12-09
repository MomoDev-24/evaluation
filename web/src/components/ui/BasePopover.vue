<script setup lang="ts">
import { ref } from 'vue'
import { useClickOutside } from '@/composables/useClickOutside'

/**
 * Menu déroulant générique : le déclencheur est fourni par le slot "trigger",
 * le contenu par le slot par défaut. Se ferme au clic extérieur et avec Échap.
 */
withDefaults(defineProps<{ align?: 'left' | 'right'; panelClass?: string }>(), {
  align: 'left',
  panelClass: 'w-56',
})

const open = defineModel<boolean>('open', { default: false })
const root = ref<HTMLElement | null>(null)

const toggle = () => (open.value = !open.value)
const close = () => (open.value = false)

useClickOutside(root, close)
</script>

<template>
  <div ref="root" class="relative inline-block">
    <slot name="trigger" :open="open" :toggle="toggle" />
    <Transition
      enter-from-class="opacity-0 -translate-y-1"
      enter-active-class="transition duration-100"
      leave-to-class="opacity-0 -translate-y-1"
      leave-active-class="transition duration-75"
    >
      <div
        v-if="open"
        class="absolute top-full z-30 mt-2 rounded-2xl border border-line bg-surface p-1.5 shadow-xl shadow-ink/5"
        :class="[panelClass, align === 'right' ? 'right-0' : 'left-0']"
      >
        <slot :close="close" />
      </div>
    </Transition>
  </div>
</template>
