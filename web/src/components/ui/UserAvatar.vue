<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    user: { id: number; name: string }
    size?: 'sm' | 'md'
  }>(),
  { size: 'md' },
)

// Couleur stable par utilisateur, choisie dans les pastels du thème.
const palette = [
  'bg-pastel-violet',
  'bg-pastel-blue',
  'bg-pastel-yellow',
  'bg-pastel-pink',
  'bg-brand-400',
]

const initials = computed(() =>
  props.user.name
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join(''),
)

const color = computed(() => palette[props.user.id % palette.length])
</script>

<template>
  <span
    class="inline-flex shrink-0 items-center justify-center rounded-full font-semibold text-white ring-2 ring-surface"
    :class="[color, size === 'sm' ? 'size-7 text-[0.65rem]' : 'size-9 text-xs']"
    :title="user.name"
    aria-hidden="true"
  >
    {{ initials }}
  </span>
</template>
