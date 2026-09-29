import { defineStore } from 'pinia'
import api from '../lib/api'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: JSON.parse(localStorage.getItem('arsipku_user') || 'null'),
    token: localStorage.getItem('arsipku_token') || null,
  }),

  getters: {
    isLoggedIn: (state) => !!state.token,
  },

  actions: {
    async login(email, password) {
      const response = await api.post('/auth/login', { email, password, device_name: 'web' })
      this.setSession(response.data.data)
    },

    async register(name, email, password, passwordConfirmation) {
      const response = await api.post('/auth/register', {
        name,
        email,
        password,
        password_confirmation: passwordConfirmation,
        device_name: 'web',
      })
      this.setSession(response.data.data)
    },

    async logout() {
        try {
            await api.post('/auth/logout')
        } catch {
            // Token mungkin sudah tidak valid (misalnya sudah logout sebelumnya); tetap lanjut bersihkan sesi
        } finally {
            this.clearSession()
        }
    },

    setSession({ user, token }) {
      this.user = user
      this.token = token
      localStorage.setItem('arsipku_user', JSON.stringify(user))
      localStorage.setItem('arsipku_token', token)
    },

    clearSession() {
      this.user = null
      this.token = null
      localStorage.removeItem('arsipku_user')
      localStorage.removeItem('arsipku_token')
    },
  },
})