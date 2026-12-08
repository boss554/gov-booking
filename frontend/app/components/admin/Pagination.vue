<script setup lang="ts">
const props = defineProps<{ meta: { current_page: number, last_page: number, total: number, from: number | null, to: number | null } }>()
const emit = defineEmits<{ page: [page: number] }>()
const go = (p: number) => { if (p >= 1 && p <= props.meta.last_page) emit('page', p) }
</script>

<template>
  <div v-if="meta.total" class="flex items-center justify-between gap-4 border-t border-line px-4 py-3 text-[12px] text-muted">
    <span>{{ meta.from }}–{{ meta.to }} of {{ meta.total }}</span>
    <div v-if="meta.last_page > 1" class="flex items-center gap-1">
      <UiButton size="sm" variant="secondary" icon="lucide:chevron-left" :disabled="meta.current_page === 1" aria-label="Previous page" @click="go(meta.current_page - 1)" />
      <span class="px-2">Page {{ meta.current_page }} of {{ meta.last_page }}</span>
      <UiButton size="sm" variant="secondary" icon="lucide:chevron-right" :disabled="meta.current_page === meta.last_page" aria-label="Next page" @click="go(meta.current_page + 1)" />
    </div>
  </div>
</template>
