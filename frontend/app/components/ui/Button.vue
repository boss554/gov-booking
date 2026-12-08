<script setup lang="ts">
import type { RouteLocationRaw } from 'vue-router'

const props = withDefaults(defineProps<{
  variant?: 'primary' | 'secondary' | 'ghost' | 'danger' | 'dark' | 'outline-light'
  size?: 'sm' | 'md' | 'lg'
  to?: RouteLocationRaw
  type?: 'button' | 'submit'
  icon?: string
  iconRight?: string
  loading?: boolean
  disabled?: boolean
  block?: boolean
}>(), { variant: 'primary', size: 'md', type: 'button' })

const classes = computed(() => [
  'inline-flex items-center justify-center gap-2 rounded-control font-semibold whitespace-nowrap transition duration-150 select-none',
  'disabled:cursor-not-allowed focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
  {
    sm: 'h-8 px-3 text-xs',
    md: 'h-10 px-4 text-sm',
    lg: 'h-12 px-6 text-[15px]',
  }[props.size],
  {
    'primary': 'bg-linear-to-b from-[#d4a24c] to-primary-hover text-white shadow-[0_6px_18px_-6px_rgb(169_119_43/0.7)] hover:brightness-105 hover:-translate-y-px active:translate-y-0 disabled:from-[#e7cfa2] disabled:to-[#dcbf8c] disabled:shadow-none disabled:translate-y-0',
    'secondary': 'border border-line bg-white text-ink shadow-sm hover:border-primary/40 hover:bg-bg disabled:opacity-60',
    'ghost': 'text-ink hover:bg-black/5 disabled:opacity-50',
    'danger': 'bg-danger text-white shadow-sm hover:brightness-110 disabled:opacity-60',
    'dark': 'bg-secondary-950 text-white hover:bg-secondary-800 disabled:opacity-60',
    'outline-light': 'border border-white/15 bg-white/5 text-white hover:bg-white/10',
  }[props.variant],
  props.block ? 'w-full' : '',
])
</script>

<template>
  <NuxtLink v-if="to" :to="to" :class="classes">
    <Icon v-if="icon" :name="icon" class="size-4" />
    <slot />
    <Icon v-if="iconRight" :name="iconRight" class="size-4" />
  </NuxtLink>
  <button v-else :type="type" :class="classes" :disabled="disabled || loading">
    <Icon v-if="loading" name="lucide:loader-circle" class="size-4 animate-spin" />
    <Icon v-else-if="icon" :name="icon" class="size-4" />
    <slot />
    <Icon v-if="iconRight && !loading" :name="iconRight" class="size-4" />
  </button>
</template>
