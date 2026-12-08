<script setup lang="ts" generic="T extends string | number">
export interface SelectOption<V> {
  value: V
  label: string
  hint?: string
}

const props = withDefaults(defineProps<{
  options: SelectOption<T>[]
  placeholder?: string
  searchable?: boolean
  searchPlaceholder?: string
  icon?: string
  error?: boolean
  disabled?: boolean
  compact?: boolean
}>(), { placeholder: 'Select…', searchPlaceholder: 'Search…' })

const model = defineModel<T | null>()
const emit = defineEmits<{ search: [term: string] }>()

const open = ref(false)
const term = ref('')
const root = ref<HTMLElement>()
const searchInput = ref<HTMLInputElement>()
const active = ref(0)

const selected = computed(() => props.options.find(o => o.value === model.value) ?? null)
const filtered = computed(() => {
  if (!props.searchable || !term.value) return props.options
  const t = term.value.toLowerCase()
  return props.options.filter(o => o.label.toLowerCase().includes(t))
})

onClickOutside(root, () => (open.value = false))

watch(open, async (isOpen) => {
  if (!isOpen) return
  term.value = ''
  active.value = Math.max(0, filtered.value.findIndex(o => o.value === model.value))
  await nextTick()
  searchInput.value?.focus()
})
watch(term, (t) => {
  active.value = 0
  emit('search', t)
})

function choose(option: SelectOption<T>) {
  model.value = option.value
  open.value = false
}

function onKey(e: KeyboardEvent) {
  if (!open.value && ['ArrowDown', 'Enter', ' '].includes(e.key)) {
    e.preventDefault()
    open.value = true
    return
  }
  if (e.key === 'Escape') open.value = false
  if (e.key === 'ArrowDown') { e.preventDefault(); active.value = Math.min(filtered.value.length - 1, active.value + 1) }
  if (e.key === 'ArrowUp') { e.preventDefault(); active.value = Math.max(0, active.value - 1) }
  if (e.key === 'Enter' && open.value && filtered.value[active.value]) { e.preventDefault(); choose(filtered.value[active.value]!) }
}
</script>

<template>
  <div ref="root" class="relative" @keydown="onKey">
    <button
      type="button"
      :disabled="disabled"
      :aria-expanded="open"
      aria-haspopup="listbox"
      class="flex w-full items-center gap-2 rounded-control border bg-white px-3 text-left text-sm transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60"
      :class="[
        compact ? 'h-10' : 'h-11',
        open ? 'border-gold-500 ring-2 ring-gold-500/20' : error ? 'border-danger/60' : 'border-line hover:border-gold-500/40',
      ]"
      @click="open = !open"
    >
      <Icon v-if="icon" :name="icon" class="size-4 shrink-0 text-muted" />
      <span class="min-w-0 flex-1 truncate" :class="selected ? 'text-ink' : 'text-muted/70'">{{ selected?.label ?? placeholder }}</span>
      <Icon name="lucide:chevron-down" class="size-4 shrink-0 text-muted transition" :class="{ 'rotate-180': open }" />
    </button>

    <Transition name="pop">
      <div v-if="open" class="absolute z-40 mt-1.5 w-full min-w-48 overflow-hidden rounded-xl border border-line bg-white shadow-raised">
        <div v-if="searchable" class="border-b border-line p-2">
          <div class="flex h-9 items-center gap-2 rounded-lg border border-gold-500/50 px-2.5 ring-2 ring-gold-500/15">
            <Icon name="lucide:search" class="size-3.5 text-muted" />
            <input ref="searchInput" v-model="term" :placeholder="searchPlaceholder" class="min-w-0 flex-1 bg-transparent text-sm outline-none">
          </div>
        </div>
        <ul role="listbox" class="max-h-64 overflow-y-auto p-1">
          <li
            v-for="(option, i) in filtered"
            :key="String(option.value)"
            role="option"
            :aria-selected="option.value === model"
            class="flex cursor-pointer items-center gap-2 rounded-lg px-2.5 py-2 text-sm"
            :class="[i === active ? 'bg-cream' : '', option.value === model ? 'bg-[#f6ecd9] text-gold-600' : 'text-ink']"
            @mouseenter="active = i"
            @click="choose(option)"
          >
            <div class="min-w-0 flex-1">
              <p class="truncate font-medium">{{ option.label }}</p>
              <p v-if="option.hint" class="text-[11px] text-muted">{{ option.hint }}</p>
            </div>
            <Icon v-if="option.value === model" name="lucide:check" class="size-4" />
          </li>
          <li v-if="!filtered.length" class="px-3 py-3 text-sm text-muted">No matches</li>
        </ul>
      </div>
    </Transition>
  </div>
</template>
