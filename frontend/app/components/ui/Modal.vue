<script setup lang="ts">
const props = withDefaults(defineProps<{ title?: string, subtitle?: string, width?: 'sm' | 'md' | 'lg' | 'xl' }>(), { width: 'md' })
const open = defineModel<boolean>('open', { default: false })

const widths = { sm: 'max-w-sm', md: 'max-w-md', lg: 'max-w-2xl', xl: 'max-w-3xl' }

onKeyStroke('Escape', () => { if (open.value) open.value = false })
watch(open, (isOpen) => {
  if (import.meta.client) document.body.style.overflow = isOpen ? 'hidden' : ''
})
onBeforeUnmount(() => { if (import.meta.client) document.body.style.overflow = '' })
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200" enter-from-class="opacity-0"
      leave-active-class="transition duration-150" leave-to-class="opacity-0"
    >
      <div v-if="open" class="fixed inset-0 z-50 flex items-end justify-center bg-secondary-950/40 p-0 backdrop-blur-sm sm:items-center sm:p-4" @click.self="open = false">
        <div
          role="dialog" aria-modal="true" :aria-label="title"
          class="flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-raised sm:rounded-2xl" :class="widths[props.width]"
        >
          <header v-if="title" class="flex items-start justify-between gap-4 px-5 pt-5">
            <div>
              <h2 class="font-display text-lg font-bold">{{ title }}</h2>
              <p v-if="subtitle" class="mt-0.5 text-sm text-muted">{{ subtitle }}</p>
            </div>
            <button type="button" class="rounded-lg p-1 text-muted hover:bg-black/5" aria-label="Close" @click="open = false">
              <Icon name="lucide:x" class="size-4" />
            </button>
          </header>
          <div class="overflow-y-auto px-5 py-4"><slot /></div>
          <footer v-if="$slots.footer" class="flex justify-end gap-2 border-t border-line bg-bg/50 px-5 py-3.5">
            <slot name="footer" />
          </footer>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
