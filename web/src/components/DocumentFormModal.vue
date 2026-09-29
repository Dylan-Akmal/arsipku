<script setup>
import { ref, watch } from 'vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  categories: { type: Array, default: () => [] },
  document: { type: Object, default: null },
})

const emit = defineEmits(['close', 'submit'])

const form = ref({ category_id: '', title: '', document_number: '', expiry_date: '', notes: '' })
const errorMessage = ref('')
const isSaving = ref(false)

watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) return
    errorMessage.value = ''
    form.value = props.document
      ? {
          category_id: props.document.category?.id ?? '',
          title: props.document.title ?? '',
          document_number: props.document.document_number ?? '',
          expiry_date: props.document.expiry_date ?? '',
          notes: props.document.notes ?? '',
        }
      : { category_id: '', title: '', document_number: '', expiry_date: '', notes: '' }
  }
)

async function handleSubmit() {
  errorMessage.value = ''
  isSaving.value = true
  try {
    const payload = { ...form.value }
    if (!payload.expiry_date) delete payload.expiry_date
    if (!payload.document_number) delete payload.document_number
    if (!payload.notes) delete payload.notes
    await emit('submit', payload)
  } catch (error) {
    const errors = error.response?.data?.errors
    errorMessage.value = errors ? Object.values(errors)[0][0] : 'Gagal menyimpan dokumen.'
  } finally {
    isSaving.value = false
  }
}
</script>

<template>
  <div v-if="open" class="fixed inset-0 bg-black/40 flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-md p-6">
      <h2 class="text-lg font-semibold text-gray-800 mb-4">
        {{ document ? 'Ubah Dokumen' : 'Tambah Dokumen' }}
      </h2>

      <form @submit.prevent="handleSubmit" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
          <select v-model="form.category_id" required class="w-full border border-gray-300 rounded-lg px-3 py-2">
            <option value="" disabled>Pilih kategori</option>
            <option v-for="category in categories" :key="category.id" :value="category.id">
              {{ category.name }}
            </option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Judul Dokumen</label>
          <input v-model="form.title" type="text" required placeholder="Contoh: SIM A" class="w-full border border-gray-300 rounded-lg px-3 py-2" />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Nomor Dokumen (opsional)</label>
          <input v-model="form.document_number" type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2" />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Berlaku (opsional)</label>
          <input v-model="form.expiry_date" type="date" class="w-full border border-gray-300 rounded-lg px-3 py-2" />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Catatan (opsional)</label>
          <textarea v-model="form.notes" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2"></textarea>
        </div>

        <p v-if="errorMessage" class="text-sm text-red-600">{{ errorMessage }}</p>

        <div class="flex justify-end gap-2 pt-2">
          <button type="button" @click="emit('close')" class="px-4 py-2 rounded-lg text-gray-600 hover:bg-gray-100">
            Batal
          </button>
          <button type="submit" :disabled="isSaving" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-medium hover:bg-blue-700 disabled:opacity-50">
            {{ isSaving ? 'Menyimpan...' : 'Simpan' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>