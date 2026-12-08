<script setup lang="ts">
/** Six single-digit boxes with auto-advance, backspace and paste support. */
const props = defineProps<{ error?: boolean, disabled?: boolean }>()
const model = defineModel<string>({ default: '' })
const emit = defineEmits<{ complete: [code: string] }>()

const boxes = ref<HTMLInputElement[]>([])
const digits = computed(() => Array.from({ length: 6 }, (_, i) => model.value[i] ?? ''))

function setDigits(value: string) {
  model.value = value.replace(/\D/g, '').slice(0, 6)
  if (model.value.length === 6) emit('complete', model.value)
}

function onInput(i: number, event: Event) {
  const input = event.target as HTMLInputElement
  const typed = input.value.replace(/\D/g, '')
  if (typed.length > 1) { // paste into one box
    setDigits(typed)
    boxes.value[Math.min(5, typed.length)]?.focus()
    return
  }
  const next = digits.value.slice()
  next[i] = typed
  setDigits(next.join(''))
  input.value = typed
  if (typed && i < 5) boxes.value[i + 1]?.focus()
}

function onKeydown(i: number, event: KeyboardEvent) {
  if (event.key === 'Backspace' && !digits.value[i] && i > 0) boxes.value[i - 1]?.focus()
  if (event.key === 'ArrowLeft' && i > 0) boxes.value[i - 1]?.focus()
  if (event.key === 'ArrowRight' && i < 5) boxes.value[i + 1]?.focus()
}

function onPaste(event: ClipboardEvent) {
  event.preventDefault()
  setDigits(event.clipboardData?.getData('text') ?? '')
  boxes.value[Math.min(5, model.value.length)]?.focus()
}

defineExpose({ focus: () => boxes.value[Math.min(5, model.value.length)]?.focus() })
onMounted(() => boxes.value[0]?.focus())
watch(() => props.error, (e) => { if (e) boxes.value[0]?.focus() })
</script>

<template>
  <div class="flex justify-center gap-2" @paste="onPaste">
    <input
      v-for="(digit, i) in digits" :key="i"
      :ref="el => { if (el) boxes[i] = el as HTMLInputElement }"
      :value="digit"
      inputmode="numeric" autocomplete="one-time-code" maxlength="6" :disabled="disabled"
      :aria-label="`Digit ${i + 1}`"
      class="size-12 rounded-xl border bg-white text-center font-display text-xl font-bold transition outline-none focus:ring-2"
      :class="error ? 'border-danger/60 focus:ring-danger/20' : digit ? 'border-gold-500/60 focus:ring-gold-500/25' : 'border-line focus:border-gold-500 focus:ring-gold-500/25'"
      @input="onInput(i, $event)" @keydown="onKeydown(i, $event)" @focus="($event.target as HTMLInputElement).select()"
    >
  </div>
</template>
