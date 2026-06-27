<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { usePropertyAuthStore } from '../stores/auth'
import { usePropertyNotificationStore } from '../stores/notifications'

const authStore = usePropertyAuthStore()
const notificationStore = usePropertyNotificationStore()
const router = useRouter()

const email = ref('')
const password = ref('')
const loading = ref(false)
const errorMsg = ref('')

const handleLogin = async () => {
  errorMsg.value = ''
  loading.value = true
  try {
    await authStore.login(email.value, password.value)
    notificationStore.add('Login sukses! Selamat datang kembali.', 'success', 'Login Berhasil')
    router.push({ name: 'catalog' })
  } catch (err) {
    errorMsg.value = err.response?.data?.message || 'Login gagal. Silakan periksa kembali email & password Anda.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="main-content" style="display: flex; align-items: center; justify-content: center; min-height: 70vh;">
    <div class="glass-panel" style="width: 100%; max-width: 420px; padding: 2rem; display: flex; flex-direction: column; gap: 1.5rem;">
      <div style="text-align: center;">
        <h2 style="font-size: 1.75rem; margin-bottom: 0.25rem;">Masuk Kolektor</h2>
        <p style="color: var(--text-secondary); font-size: 0.85rem;">
          Gunakan akun terdaftar Anda untuk mulai menawar.
        </p>
      </div>

      <form @submit.prevent="handleLogin" style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="form-group" style="margin-bottom: 0;">
          <label for="email">Alamat Email</label>
          <input 
            id="email" 
            v-model="email" 
            type="email" 
            class="input-control" 
            placeholder="nama@email.com" 
            required 
            :disabled="loading"
          />
        </div>

        <div class="form-group" style="margin-bottom: 0;">
          <label for="password">Kata Sandi (Password)</label>
          <input 
            id="password" 
            v-model="password" 
            type="password" 
            class="input-control" 
            placeholder="••••••••" 
            required 
            :disabled="loading"
          />
        </div>

        <span v-if="errorMsg" style="color: var(--status-ended); font-size: 0.8rem; font-weight: 500;">
          {{ errorMsg }}
        </span>

        <button type="submit" class="btn btn-primary" style="width: 100%;" :disabled="loading">
          <span v-if="loading">Menghubungkan...</span>
          <span v-else>Masuk Platform</span>
        </button>
      </form>

      <div style="text-align: center; font-size: 0.85rem; color: var(--text-secondary);">
        Belum memiliki akun?
        <router-link :to="{ name: 'register' }" style="color: var(--accent-gold); font-weight: 600; text-decoration: underline;">
          Daftar Sekarang
        </router-link>
      </div>
    </div>
  </div>
</template>
