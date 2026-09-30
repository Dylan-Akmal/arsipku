<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { fetchCategories, fetchDocuments, fetchDocumentSummary, createDocument, updateDocument, deleteDocument, renewDocument } from '../lib/documents'
import ExpiryBadge from '../components/ExpiryBadge.vue'
import DocumentFormModal from '../components/DocumentFormModal.vue'
import ConfirmDeleteModal from '../components/ConfirmDeleteModal.vue'
import { RouterLink } from 'vue-router'

const auth = useAuthStore()
const router = useRouter()

const documents = ref([])
const categories = ref([])
const summary = ref(null)
const searchQuery = ref('')
const expiryFilter = ref('')
const isLoading = ref(true)
const isModalOpen = ref(false)
const editingDocument = ref(null)

async function loadData() {
  isLoading.value = true
  const [documentsRes, categoriesRes, summaryRes] = await Promise.all([
    fetchDocuments({ search: searchQuery.value || undefined, expiry: expiryFilter.value || undefined }),
    fetchCategories(),
    fetchDocumentSummary(),
  ])
  documents.value = documentsRes.data
  categories.value = categoriesRes
  summary.value = summaryRes
  isLoading.value = false
}

onMounted(loadData)

function openAddModal() {
  editingDocument.value = null
  isModalOpen.value = true
}

function openEditModal(document) {
  editingDocument.value = document
  isModalOpen.value = true
}

async function handleSubmit(payload) {
  if (editingDocument.value) {
    await updateDocument(editingDocument.value.id, payload)
  } else {
    await createDocument(payload)
  }
  isModalOpen.value = false
  await loadData()
}

const isDeleteModalOpen = ref(false)
const deletingDocument = ref(null)

function openDeleteModal(document) {
  deletingDocument.value = document
  isDeleteModalOpen.value = true
}

async function handleDelete() {
  await deleteDocument(deletingDocument.value.id)
  isDeleteModalOpen.value = false
  await loadData()
}

async function handleRenew(document) {
  const newDate = prompt('Tanggal berlaku baru (YYYY-MM-DD):')
  if (!newDate) return
  try {
    await renewDocument(document.id, newDate)
    await loadData()
  } catch (error) {
    alert(error.response?.data?.message || 'Gagal memperpanjang dokumen.')
  }
}

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <header class="bg-white shadow-sm px-6 py-4 flex items-center justify-between">
        <h1 class="text-xl font-semibold text-gray-800">Arsipku</h1>
            <div class="flex items-center gap-4">
                <span class="text-sm text-gray-600">Halo, {{ auth.user?.name }}</span>
                <RouterLink to="/trash" class="text-sm text-gray-500 hover:underline">Sampah</RouterLink>
                <button @click="handleLogout" class="text-sm text-red-600 font-medium">Keluar</button>
            </div>
    </header>

    <main class="p-6 max-w-5xl mx-auto">
      <div v-if="summary" class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl p-4 shadow-sm">
          <p class="text-sm text-gray-500">Total Aktif</p>
          <p class="text-2xl font-semibold text-gray-800">{{ summary.counts.total }}</p>
        </div>
        <div class="bg-white rounded-xl p-4 shadow-sm">
          <p class="text-sm text-gray-500">Sudah Habis</p>
          <p class="text-2xl font-semibold text-red-600">{{ summary.counts.expired }}</p>
        </div>
        <div class="bg-white rounded-xl p-4 shadow-sm">
          <p class="text-sm text-gray-500">Segera Habis</p>
          <p class="text-2xl font-semibold text-yellow-600">{{ summary.counts.expiring_soon }}</p>
        </div>
        <div class="bg-white rounded-xl p-4 shadow-sm">
          <p class="text-sm text-gray-500">Masih Berlaku</p>
          <p class="text-2xl font-semibold text-green-600">{{ summary.counts.valid }}</p>
        </div>
      </div>

      <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
        <div class="flex gap-2 flex-wrap">
          <input
            v-model="searchQuery"
            @keyup.enter="loadData"
            type="text"
            placeholder="Cari dokumen..."
            class="border border-gray-300 rounded-lg px-3 py-2 text-sm"
          />
          <select v-model="expiryFilter" @change="loadData" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            <option value="expired">Sudah Habis</option>
            <option value="expiring_soon">Segera Habis</option>
            <option value="valid">Masih Berlaku</option>
            <option value="no_expiry">Tanpa Batas</option>
          </select>
        </div>
        <button @click="openAddModal" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700">
          + Tambah Dokumen
        </button>
      </div>

      <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <p v-if="isLoading" class="p-6 text-gray-500 text-sm">Memuat...</p>
        <p v-else-if="documents.length === 0" class="p-6 text-gray-500 text-sm">Belum ada dokumen.</p>
        <table v-else class="w-full text-sm">
          <thead class="bg-gray-50 text-left text-gray-500">
            <tr>
              <th class="px-4 py-3">Judul</th>
              <th class="px-4 py-3">Kategori</th>
              <th class="px-4 py-3">Tanggal Berlaku</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="doc in documents" :key="doc.id" class="border-t">
              <td class="px-4 py-3 font-medium">
                <RouterLink :to="`/documents/${doc.id}`" class="text-blue-600 hover:underline">{{ doc.title }}</RouterLink>
              </td>
              <td class="px-4 py-3 text-gray-600">{{ doc.category?.name }}</td>
              <td class="px-4 py-3 text-gray-600">{{ doc.expiry_date || '-' }}</td>
              <td class="px-4 py-3"><ExpiryBadge :status="doc.expiry_status" /></td>
              <td class="px-4 py-3">
                <div class="flex gap-2">
                  <button @click="openEditModal(doc)" class="text-blue-600 hover:underline">Ubah</button>
                  <button v-if="doc.expiry_status !== 'no_expiry'" @click="handleRenew(doc)" class="text-green-600 hover:underline">Perpanjang</button>
                  <button @click="openDeleteModal(doc)" class="text-red-600 hover:underline">Hapus</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>

    <!-- Modal Tambah / Ubah Dokumen -->
    <DocumentFormModal
      :open="isModalOpen"
      :categories="categories"
      :document="editingDocument"
      @close="isModalOpen = false"
      @submit="handleSubmit"
    />

    <!-- Modal Konfirmasi Hapus -->
    <ConfirmDeleteModal
      :open="isDeleteModalOpen"
      :title="deletingDocument?.title || ''"
      @close="isDeleteModalOpen = false"
      @confirm="handleDelete"
    />
  </div>
</template>