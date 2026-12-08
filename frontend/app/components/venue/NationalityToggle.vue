<script setup lang="ts">
import type { Nationality } from '~/types/api'

const model = defineModel<Nationality>({ required: true })
const options: { value: Nationality, label: string, icon: string }[] = [
  { value: 'indian', label: 'Indian national', icon: 'lucide:user' },
  { value: 'foreign', label: 'Foreign national', icon: 'lucide:globe' },
]
</script>

<template>
  <UiSegmented v-model="model" :options="options" />
</template>
