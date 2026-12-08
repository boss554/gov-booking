<script setup lang="ts">
const { dialog, answer } = useConfirm()
const open = computed({ get: () => !!dialog.value, set: v => { if (!v) answer(false) } })
</script>

<template>
  <UiModal v-model:open="open" :title="dialog?.title" width="sm">
    <div class="flex gap-3">
      <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-danger-soft text-danger">
        <Icon name="lucide:triangle-alert" class="size-4" />
      </div>
      <p class="text-sm text-muted">{{ dialog?.message }}</p>
    </div>
    <div class="mt-5 flex justify-end gap-2">
      <UiButton variant="secondary" @click="answer(false)">{{ dialog?.cancelLabel ?? 'Cancel' }}</UiButton>
      <UiButton :variant="dialog?.danger ? 'danger' : 'primary'" @click="answer(true)">{{ dialog?.confirmLabel }}</UiButton>
    </div>
  </UiModal>
</template>
