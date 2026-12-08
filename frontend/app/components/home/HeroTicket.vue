<script setup lang="ts">
/** Decorative ticket in the hero; the barcode is a real Code 128 of a sample code. */
</script>

<template>
  <div class="w-full max-w-64 rotate-2 overflow-hidden rounded-2xl bg-white shadow-[0_30px_60px_-20px_rgb(0_0_0/0.6)] transition duration-500 hover:rotate-0" aria-hidden="true">
    <div class="flex items-center justify-between bg-linear-to-r from-primary-light to-primary px-4 py-2.5 text-[10px] font-semibold tracking-[0.2em] text-white">
      ADMISSION TICKET
      <Icon name="lucide:ticket" class="size-3.5" />
    </div>
    <div class="p-4">
      <p class="label-caps">Visitor</p>
      <p class="font-display text-lg font-bold text-ink">A. Sharma</p>
      <div class="mt-3 grid grid-cols-2 gap-1.5">
        <UiVenueChip slug="library" />
        <UiVenueChip slug="submarine" />
        <UiVenueChip slug="lightshow" />
        <UiVenueChip slug="garden" />
      </div>
      <div class="mt-4 rounded-lg bg-bg/60 px-3 pt-3 pb-2">
        <ClientOnly><UiBarcode value="MHM7KQ2X9F4AB2" :height="44" /></ClientOnly>
        <p class="mt-1.5 text-center font-mono text-[11px] tracking-[0.25em] text-muted">MHM 7KQ2 X9F4</p>
      </div>
    </div>
  </div>
</template>
