<script setup>
import { ref, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { fetchTrashedDocuments, restoreDocument } from '../lib/documents'

const documents = ref([])
const isLoading = ref(true)

async function loadTrash() {
  isLoading.value = true
  const res = await fetchTrashedDocuments()
  documents.value = res.data
  isLoading.value = false
}

onMounted(loadTrash)

async function handleRestore(document) {
  await restoreDocument(document.id)
  await loadTrash()
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <header class="bg-white shadow-sm px-6 py-4 flex items-center justify-between">
      <h1 class="text-xl font-semibold text-gray-800">Sampah</h1>
      <RouterLink to="/" class="text-sm text-blue-600 font-medium">Kembali ke Dashboard</RouterLink>
    </header>

    <main class="p-6 max-w-3xl mx-auto">
      <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <p v-if="isLoading" class="p-6 text-gray-500 text-sm">Memuat...</p>
        <p v-else-if="documents.length === 0" class="p-6 text-gray-500 text-sm">Sampah kosong.</p>
        <table v-else class="w-full text-sm">
          <thead class="bg-gray-50 text-left text-gray-500">
            <tr>
              <th class="px-4 py-3">Judul</th>
              <th class="px-4 py-3">Kategori</th>
              <th class="px-4 py-3">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="doc in documents" :key="doc.id" class="border-t">
              <td class="px-4 py-3 font-medium text-gray-800">{{ doc.title }}</td>
              <td class="px-4 py-3 text-gray-600">{{ doc.category?.name }}</td>
              <td class="px-4 py-3">
                <button @click="handleRestore(doc)" class="text-green-600 hover:underline">Pulihkan</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</template>