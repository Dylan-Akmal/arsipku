<script setup>
import { ref, watch } from 'vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  title: { type: String, default: '' },
})

const emit = defineEmits(['close', 'confirm'])

const typedTitle = ref('')

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) typedTitle.value = ''
  }
)
</script>

<template>
  <div v-if="open" class="fixed inset-0 bg-black/40 flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-sm p-6">
      <h2 class="text-lg font-semibold text-gray-800 mb-2">Hapus Dokumen</h2>
      <p class="text-sm text-gray-600 mb-4">
        Untuk mengonfirmasi, ketik <span class="font-semibold">{{ title }}</span> di kolom bawah ini.
        Dokumen masih bisa dipulihkan lewat halaman Sampah.
      </p>

      <input
        v-model="typedTitle"
        type="text"
        class="w-full border border-gray-300 rounded-lg px-3 py-2 mb-4"
        :placeholder="title"
      />

      <div class="flex justify-end gap-2">
        <button @click="emit('close')" class="px-4 py-2 rounded-lg text-gray-600 hover:bg-gray-100">
          Batal
        </button>
        <button
          :disabled="typedTitle !== title"
          @click="emit('confirm')"
          class="px-4 py-2 rounded-lg bg-red-600 text-white font-medium hover:bg-red-700 disabled:opacity-40 disabled:cursor-not-allowed"
        >
          Hapus
        </button>
      </div>
    </div>
  </div>
</template>