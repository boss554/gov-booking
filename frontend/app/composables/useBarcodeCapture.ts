/**
 * Wireless barcode readers "type" the code and press Enter. This sends any typing
 * that happens outside a form field to the barcode input, so staff never need to click it.
 */
export function useBarcodeCapture(input: Ref<HTMLInputElement | null | undefined>) {
  function onKeydown(event: KeyboardEvent) {
    const target = event.target as HTMLElement | null
    const editable = target?.closest('input, textarea, select, [contenteditable="true"]')
    if (editable || event.metaKey || event.ctrlKey || event.altKey) return
    if (event.key.length === 1 && /[\w\s-]/.test(event.key)) {
      input.value?.focus()
    }
  }

  onMounted(() => window.addEventListener('keydown', onKeydown, true))
  onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown, true))
}
