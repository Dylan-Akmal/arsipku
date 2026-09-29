<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { fetchDocument, uploadDocumentFile, deleteDocumentFile, openDocumentFile } from '../lib/documents'
import ExpiryBadge from '../components/ExpiryBadge.vue'

const route = useRoute()
const documentId = route.params.id

const document = ref(null)
const isLoading = ref(true)
const isUploading = ref(false)
const errorMessage = ref('')
const fileInput = ref(null)

async function loadDocument() {
  isLoading.value = true
  document.value = await fetchDocument(documentId)
  isLoading.value = false
}

onMounted(loadDocument)

function triggerFilePicker() {
  fileInput.value?.click()
}

async function handleFileSelected(event) {
  const file = event.target.files[0]
  if (!file) return

  errorMessage.value = ''
  isUploading.value = true
  try {
    await uploadDocumentFile(documentId, file)
    await loadDocument()
  } catch (error) {
    const errors = error.response?.data?.errors
    errorMessage.value = errors ? Object.values(errors)[0][0] : (error.response?.data?.message || 'Gagal mengunggah berkas.')
  } finally {
    isUploading.value = false
    event.target.value = ''
  }
}

async function handleDeleteFile(file) {
  if (!confirm(`Hapus berkas "${file.original_name}"?`)) return
  await deleteDocumentFile(documentId, file.id)
  await loadDocument()
}

function formatSize(bytes) {
  if (bytes < 1024) return `${bytes} B`
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <header class="bg-white shadow-sm px-6 py-4 flex items-center justify-between">
      <h1 class="text-xl font-semibold text-gray-800">Arsipku</h1>
      <RouterLink to="/" class="text-sm text-blue-600 font-medium">Kembali ke Dashboard</RouterLink>
    </header>

    <main class="p-6 max-w-2xl mx-auto">
      <p v-if="isLoading" class="text-gray-500 text-sm">Memuat...</p>

      <div v-else-if="document" class="space-y-6">
        <div class="bg-white rounded-xl shadow-sm p-6">
          <div class="flex items-start justify-between">
            <div>
              <h2 class="text-lg font-semibold text-gray-800">{{ document.title }}</h2>
              <p class="text-sm text-gray-500">{{ document.category?.name }}</p>
            </div>
            <ExpiryBadge :status="document.expiry_status" />
          </div>

          <dl class="mt-4 grid grid-cols-2 gap-4 text-sm">
            <div>
              <dt class="text-gray-500">Nomor Dokumen</dt>
              <dd class="text-gray-800">{{ document.document_number || '-' }}</dd>
            </div>
            <div>
              <dt class="text-gray-500">Tanggal Berlaku</dt>
              <dd class="text-gray-800">{{ document.expiry_date || '-' }}</dd>
            </div>
            <div class="col-span-2">
              <dt class="text-gray-500">Catatan</dt>
              <dd class="text-gray-800">{{ document.notes || '-' }}</dd>
            </div>
          </dl>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6">
          <div class="flex items-center justify-between mb-4">
            <h3 class="font-medium text-gray-800">Berkas ({{ document.files?.length || 0 }}/10)</h3>
            <button
              @click="triggerFilePicker"
              :disabled="isUploading || (document.files?.length || 0) >= 10"
              class="text-sm bg-blue-600 text-white px-3 py-1.5 rounded-lg hover:bg-blue-700 disabled:opacity-50"
            >
              {{ isUploading ? 'Mengunggah...' : '+ Unggah Berkas' }}
            </button>
            <input ref="fileInput" type="file" accept=".jpg,.jpeg,.png,.pdf" class="hidden" @change="handleFileSelected" />
          </div>

          <p v-if="errorMessage" class="text-sm text-red-600 mb-3">{{ errorMessage }}</p>

          <p v-if="!document.files || document.files.length === 0" class="text-sm text-gray-500">
            Belum ada berkas. Format yang didukung: JPG, PNG, PDF, maksimal 5 MB.
          </p>

          <ul v-else class="divide-y">
            <li v-for="file in document.files" :key="file.id" class="py-3 flex items-center justify-between">
              <button @click="openDocumentFile(documentId, file.id)" class="text-left text-blue-600 hover:underline">
                <p class="text-sm font-medium">{{ file.original_name }}</p>
                <p class="text-xs text-gray-500">{{ formatSize(file.size_bytes) }}</p>
              </button>
              <button @click="handleDeleteFile(file)" class="text-sm text-red-600 hover:underline">Hapus</button>
            </li>
          </ul>
        </div>
      </div>
    </main>
  </div>
</template>