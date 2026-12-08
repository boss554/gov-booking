<script setup lang="ts">
import type { NuxtError } from '#app'

const props = defineProps<{ error: NuxtError }>()
const notFound = computed(() => props.error.statusCode === 404)
useSeoMeta({ title: notFound.value ? 'Page not found' : 'Something went wrong', robots: 'noindex' })
</script>

<template>
  <div class="flex min-h-dvh flex-col items-center justify-center bg-cream px-4 text-center">
    <SiteLogo compact />
    <p class="eyebrow mt-8">{{ error.statusCode }}</p>
    <h1 class="mt-2 font-display text-4xl font-bold">{{ notFound ? 'We couldn’t find that page' : 'Something went wrong' }}</h1>
    <p class="mt-3 max-w-sm text-sm text-muted">
      {{ notFound ? 'The link may be old or mistyped.' : (error.statusMessage || 'Please try again in a moment.') }}
    </p>
    <div class="mt-6 flex gap-2">
      <UiButton icon="lucide:house" @click="clearError({ redirect: '/' })">Back to home</UiButton>
      <UiButton variant="secondary" @click="clearError({ redirect: '/book' })">Book tickets</UiButton>
    </div>
  </div>
</template>
