export interface ConfirmOptions {
  title: string
  message: string
  confirmLabel: string
  cancelLabel?: string
  danger?: boolean
}

let resolver: ((ok: boolean) => void) | null = null

/** Promise-based confirm dialog rendered by <UiConfirmHost />. */
export function useConfirm() {
  const dialog = useState<ConfirmOptions | null>('confirm-dialog', () => null)

  function ask(options: ConfirmOptions): Promise<boolean> {
    resolver?.(false)
    dialog.value = options
    return new Promise(resolve => (resolver = resolve))
  }

  function answer(ok: boolean) {
    resolver?.(ok)
    resolver = null
    dialog.value = null
  }

  return { dialog, ask, answer }
}
