<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const router = useRouter()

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
        <button @click="handleLogout" class="text-sm text-red-600 font-medium">Keluar</button>
      </div>
    </header>

    <main class="p-6">
      <p class="text-gray-500">Dashboard dokumen akan tampil di sini.</p>
    </main>
  </div>
</template>