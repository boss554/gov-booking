<script setup lang="ts">
/**
 * Hand-built calendar: past days, days outside the booking window and the weekly
 * closing day are struck through and cannot be chosen.
 */
const props = defineProps<{
  minDate: string
  maxDate: string
  closingWeekday: number | null
  disabledDates?: string[]
  error?: boolean
}>()
const model = defineModel<string | null>()

const open = ref(false)
const root = ref<HTMLElement>()
onClickOutside(root, () => (open.value = false))

const start = parseDay(props.minDate)
const view = ref({ year: start.getUTCFullYear(), month: start.getUTCMonth() })

watch(open, (isOpen) => {
  if (isOpen && model.value) {
    const d = parseDay(model.value)
    view.value = { year: d.getUTCFullYear(), month: d.getUTCMonth() }
  }
})

const monthLabel = computed(() => new Date(Date.UTC(view.value.year, view.value.month, 1))
  .toLocaleDateString('en-GB', { month: 'long', year: 'numeric', timeZone: 'UTC' }))

function isoWeekday(day: string) {
  const w = parseDay(day).getUTCDay()
  return w === 0 ? 7 : w
}

function isDisabled(day: string) {
  return day < props.minDate || day > props.maxDate
    || isoWeekday(day) === props.closingWeekday
    || !!props.disabledDates?.includes(day)
}

const cells = computed(() => {
  const first = new Date(Date.UTC(view.value.year, view.value.month, 1))
  const days = new Date(Date.UTC(view.value.year, view.value.month + 1, 0)).getUTCDate()
  const blanks = first.getUTCDay() // Sunday-first grid, as in the video
  return [
    ...Array.from({ length: blanks }, () => null),
    ...Array.from({ length: days }, (_, i) => toDay(new Date(Date.UTC(view.value.year, view.value.month, i + 1, 12)))),
  ]
})

const canPrev = computed(() => toDay(new Date(Date.UTC(view.value.year, view.value.month, 0, 12))) >= props.minDate)
const canNext = computed(() => toDay(new Date(Date.UTC(view.value.year, view.value.month + 1, 1, 12))) <= props.maxDate)

function shift(delta: number) {
  const d = new Date(Date.UTC(view.value.year, view.value.month + delta, 1))
  view.value = { year: d.getUTCFullYear(), month: d.getUTCMonth() }
}

function pick(day: string | null) {
  if (!day || isDisabled(day)) return
  model.value = day
  open.value = false
}

function firstOpenFrom(day: string, onlyWeekend = false) {
  let d = parseDay(day)
  for (let i = 0; i < 60; i++) {
    const key = toDay(d)
    const w = isoWeekday(key)
    if (!isDisabled(key) && (!onlyWeekend || w >= 6)) return key
    d = new Date(d.getTime() + 86400000)
  }
  return null
}

const shortcuts = computed(() => {
  const today = props.minDate
  const tomorrow = toDay(new Date(parseDay(today).getTime() + 86400000))
  return [
    { label: 'Today', day: isDisabled(today) ? null : today },
    { label: 'Tomorrow', day: isDisabled(tomorrow) ? null : tomorrow },
    { label: 'This weekend', day: firstOpenFrom(today, true) },
  ]
})
</script>

<template>
  <div ref="root" class="relative w-full max-w-60">
    <button
      type="button"
      class="flex h-11 w-full items-center gap-2 rounded-control border bg-white px-3 text-left text-sm transition"
      :class="open ? 'border-gold-500 ring-2 ring-gold-500/20' : error ? 'border-danger/60 ring-2 ring-danger/10' : 'border-line hover:border-gold-500/40'"
      :aria-expanded="open"
      @click="open = !open"
    >
      <Icon name="lucide:calendar" class="size-4 text-muted" />
      <span class="flex-1 truncate" :class="model ? 'text-ink' : 'text-muted/70'">{{ model ? formatLongDate(model) : 'Choose a date' }}</span>
      <Icon name="lucide:chevron-down" class="size-4 text-muted transition" :class="{ 'rotate-180': open }" />
    </button>

    <Transition name="pop">
      <div v-if="open" class="absolute z-40 mt-1.5 w-[17.5rem] rounded-2xl border border-line bg-white p-3 shadow-raised">
        <div class="mb-2 flex items-center justify-between">
          <button type="button" class="rounded-lg p-1.5 text-muted hover:bg-black/5 disabled:opacity-30" :disabled="!canPrev" aria-label="Previous month" @click="shift(-1)">
            <Icon name="lucide:chevron-left" class="size-4" />
          </button>
          <p class="font-display text-sm font-bold">{{ monthLabel }}</p>
          <button type="button" class="rounded-lg p-1.5 text-muted hover:bg-black/5 disabled:opacity-30" :disabled="!canNext" aria-label="Next month" @click="shift(1)">
            <Icon name="lucide:chevron-right" class="size-4" />
          </button>
        </div>
        <div class="grid grid-cols-7 text-center text-[10px] font-semibold text-muted">
          <span v-for="(d, i) in ['S', 'M', 'T', 'W', 'T', 'F', 'S']" :key="i" class="py-1">{{ d }}</span>
        </div>
        <div class="grid grid-cols-7 gap-0.5">
          <template v-for="(day, i) in cells" :key="i">
            <span v-if="!day" />
            <button
              v-else
              type="button"
              class="relative flex h-8 items-center justify-center rounded-lg text-xs transition"
              :class="[
                day === model ? 'bg-linear-to-b from-[#d4a24c] to-gold-600 font-semibold text-white' : '',
                isDisabled(day) ? 'cursor-not-allowed text-muted/40 line-through' : day !== model ? 'text-ink hover:bg-cream' : '',
                day === minDate && day !== model ? 'font-semibold' : '',
              ]"
              :disabled="isDisabled(day)"
              :aria-label="formatLongDate(day)"
              @click="pick(day)"
            >
              {{ Number(day.slice(8)) }}
              <span v-if="day === minDate && day !== model" class="absolute bottom-1 size-1 rounded-full bg-gold-500" />
            </button>
          </template>
        </div>
        <div class="mt-3 grid grid-cols-3 gap-1.5 border-t border-line pt-3">
          <button
            v-for="s in shortcuts" :key="s.label" type="button"
            class="rounded-lg border border-line py-1.5 text-[11px] font-medium hover:bg-cream disabled:opacity-40"
            :disabled="!s.day" @click="pick(s.day)"
          >
            {{ s.label }}
          </button>
        </div>
      </div>
    </Transition>
  </div>
</template>
