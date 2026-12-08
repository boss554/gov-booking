<script setup lang="ts">
const { toasts, dismiss } = useToast()
const icons = { success: 'lucide:circle-check', error: 'lucide:circle-x', info: 'lucide:info' }
const colors = { success: 'border-l-success text-success', error: 'border-l-danger text-danger', info: 'border-l-info text-info' }
</script>

<template>
  <div class="no-print pointer-events-none fixed right-3 bottom-3 z-60 flex w-[min(22rem,calc(100vw-1.5rem))] flex-col gap-2" aria-live="polite">
    <TransitionGroup
      enter-active-class="transition duration-200 ease-out" enter-from-class="translate-y-2 opacity-0"
      leave-active-class="transition duration-150" leave-to-class="translate-x-4 opacity-0"
    >
      <div
        v-for="toast in toasts" :key="toast.id"
        class="pointer-events-auto flex items-start gap-3 rounded-xl border border-l-4 border-line bg-white p-3.5 shadow-raised" :class="colors[toast.tone]"
      >
        <Icon :name="icons[toast.tone]" class="mt-0.5 size-4 shrink-0" />
        <div class="min-w-0 flex-1">
          <p class="text-sm font-semibold text-ink">{{ toast.title }}</p>
          <p v-if="toast.body" class="mt-0.5 text-xs text-muted">{{ toast.body }}</p>
        </div>
        <button type="button" class="text-muted hover:text-ink" aria-label="Dismiss" @click="dismiss(toast.id)">
          <Icon name="lucide:x" class="size-3.5" />
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>
