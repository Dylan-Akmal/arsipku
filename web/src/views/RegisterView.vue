<script setup>
import { ref } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const name = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const errorMessage = ref('')
const isLoading = ref(false)

const auth = useAuthStore()
const router = useRouter()

async function handleSubmit() {
  errorMessage.value = ''
  isLoading.value = true
  try {
    await auth.register(name.value, email.value, password.value, passwordConfirmation.value)
    router.push('/')
  } catch (error) {
    const errors = error.response?.data?.errors
    errorMessage.value = errors ? Object.values(errors)[0][0] : 'Registrasi gagal.'
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-50 px-4">
    <div class="w-full max-w-sm bg-white p-8 rounded-xl shadow">
      <h1 class="text-2xl font-semibold text-gray-800 mb-1">Arsipku</h1>
      <p class="text-gray-500 mb-6">Buat akun baru</p>

      <form @submit.prevent="handleSubmit" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Nama</label>
          <input v-model="name" type="text" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
          <input v-model="email" type="email" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Kata Sandi</label>
          <input v-model="password" type="password" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Ulangi Kata Sandi</label>
          <input v-model="passwordConfirmation" type="password" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" />
        </div>

        <p v-if="errorMessage" class="text-sm text-red-600">{{ errorMessage }}</p>

        <button
          type="submit"
          :disabled="isLoading"
          class="w-full bg-blue-600 text-white rounded-lg py-2 font-medium hover:bg-blue-700 disabled:opacity-50"
        >
          {{ isLoading ? 'Memproses...' : 'Daftar' }}
        </button>
      </form>

      <p class="text-sm text-gray-500 mt-4 text-center">
        Sudah punya akun?
        <RouterLink to="/login" class="text-blue-600 font-medium">Masuk</RouterLink>
      </p>
    </div>
  </div>
</template>