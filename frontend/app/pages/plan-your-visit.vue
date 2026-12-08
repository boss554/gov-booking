<script setup lang="ts">
import type { DataResponse, Faq } from '~/types/api'

useSeoMeta({
  title: 'Plan your visit',
  description: 'Opening hours, booking rules, gate procedures, directions and answers to common questions.',
})

const site = useSiteSettings()
const { data: faqs } = await useAsyncData('faqs', () => useApi()<DataResponse<Faq[]>>('/faqs'), { transform: r => r.data })
const s = computed(() => site.settings)
const openFaq = ref<number | null>(null)

useHead(() => ({
  script: [{
    type: 'application/ld+json',
    innerHTML: JSON.stringify({
      '@context': 'https://schema.org',
      '@type': 'FAQPage',
      'mainEntity': (faqs.value ?? []).map(f => ({ '@type': 'Question', 'name': f.question, 'acceptedAnswer': { '@type': 'Answer', 'text': f.answer } })),
    }),
  }],
}))
</script>

<template>
  <div class="container-page py-14">
    <header class="text-center">
      <p class="eyebrow">Before you come</p>
      <h1 class="mt-2 font-display text-4xl font-bold">Plan your visit</h1>
    </header>

    <div v-if="s" class="mt-10 grid gap-4 sm:grid-cols-3">
      <div
v-for="card in [
        { icon: 'lucide:clock', label: 'Opening hours', value: formatHours(s.opens_at, s.closes_at), note: site.closedDay ? `Closed on ${site.closedDay}s` : 'Open every day' },
        { icon: 'lucide:calendar', label: 'Book ahead', value: `Up to ${s.advance_days} days`, note: 'Same-day booking allowed' },
        { icon: 'lucide:users', label: 'Group size', value: `${s.max_visitors} per booking`, note: 'Larger groups: contact us' },
      ]" :key="card.label" class="card p-5 text-center">
        <UiIconTile :icon="card.icon" class="mx-auto" />
        <p class="label-caps mt-3">{{ card.label }}</p>
        <p class="mt-1 font-display text-lg font-bold">{{ card.value }}</p>
        <p class="text-[11px] text-muted">{{ card.note }}</p>
      </div>
    </div>

    <section class="mt-6 rounded-3xl bg-secondary-950 p-7 text-white shadow-raised sm:p-9">
      <h2 class="font-display text-2xl font-bold">At the gate</h2>
      <p class="mt-1 text-[13px] text-white/60">Every entrance and exit is scanned. Here is what the reader is checking.</p>
      <ol class="mt-5 space-y-2.5">
        <li v-for="(rule, i) in GATE_RULES" :key="i" class="flex items-center gap-3 rounded-xl bg-white/5 px-4 py-3 ring-1 ring-white/10">
          <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-primary/20 text-[11px] font-semibold text-primary-light">{{ i + 1 }}</span>
          <span class="text-[13px] text-white/80">{{ rule }}</span>
        </li>
      </ol>
    </section>

    <section v-if="faqs?.length" class="mt-12">
      <h2 class="font-display text-2xl font-bold">Questions we get asked</h2>
      <div class="mt-5 space-y-2.5">
        <div v-for="(item, i) in faqs ?? []" :key="item.id" class="card overflow-hidden">
          <button
            type="button" class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-sm font-medium"
            :aria-expanded="openFaq === i" @click="openFaq = openFaq === i ? null : i"
          >
            {{ item.question }}
            <span class="flex size-6 shrink-0 items-center justify-center rounded-md bg-bg">
              <Icon name="lucide:chevron-down" class="size-4 text-muted transition duration-200" :class="{ 'rotate-180': openFaq === i }" />
            </span>
          </button>
          <div class="grid transition-all duration-300" :class="openFaq === i ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
            <div class="overflow-hidden">
              <p class="px-5 pb-4 text-[13px] leading-relaxed text-muted">{{ item.answer }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section v-if="s" class="card mt-8 p-6 text-center">
      <UiPill tone="gold" icon="lucide:map-pin">{{ s.address }}</UiPill>
      <p class="mx-auto mt-3 max-w-md text-[13px] text-muted">
        {{ s.directions }}
      </p>
      <UiButton to="/book" class="mt-5" icon-right="lucide:arrow-right">Book your visit</UiButton>
    </section>
  </div>
</template>
