import { onBeforeUnmount, onMounted, type Ref } from 'vue'

/** Appelle `handler` lors d'un clic en dehors de l'élément ou d'un appui sur Échap. */
export function useClickOutside(target: Ref<HTMLElement | null>, handler: () => void): void {
  function onPointerDown(event: PointerEvent): void {
    if (target.value && !target.value.contains(event.target as Node)) handler()
  }

  function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') handler()
  }

  onMounted(() => {
    document.addEventListener('pointerdown', onPointerDown)
    document.addEventListener('keydown', onKeydown)
  })

  onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onPointerDown)
    document.removeEventListener('keydown', onKeydown)
  })
}
