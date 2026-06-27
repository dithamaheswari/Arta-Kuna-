<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { usePropertyAuthStore } from '../stores/auth'
import { usePropertyNotificationStore } from '../stores/notifications'

const authStore = usePropertyAuthStore()
const notificationStore = usePropertyNotificationStore()
const router = useRouter()

const name = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const loading = ref(false)
const errorMsg = ref('')

const handleRegister = async () => {
  errorMsg.value = ''

  if (password.value !== passwordConfirmation.value) {
    errorMsg.value = 'Konfirmasi password tidak cocok.'
    return
  }

  loading.value = true
  try {
    await authStore.register(
      name.value,
      email.value,
      password.value,
      passwordConfirmation.value
    )
    notificationStore.add('Registrasi berhasil! Akun Anda siap digunakan.', 'success', 'Registrasi Sukses')
    router.push({ name: 'catalog' })
  } catch (err) {
    errorMsg.value = err.response?.data?.message || 'Registrasi gagal. Cek kembali data yang diisi.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="main-content" style="display: flex; align-items: center; justify-content: center; min-height: 70vh;">
    <div class="glass-panel" style="width: 100%; max-width: 440px; padding: 2rem; display: flex; flex-direction: column; gap: 1.5rem;">
      <div style="text-align: center;">
        <h2 style="font-size: 1.75rem; margin-bottom: 0.25rem;">Daftar Kolektor</h2>
        <p style="color: var(--text-secondary); font-size: 0.85rem;">
          Lengkapi formulir untuk bertindak sebagai penjual & penawar.
        </p>
      </div>

      <form @submit.prevent="handleRegister" style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="form-group" style="margin-bottom: 0;">
          <label for="name">Nama Lengkap</label>
          <input 
            id="name" 
            v-model="name" 
            type="text" 
            class="input-control" 
            placeholder="Contoh: Budi Santoso" 
            required 
            :disabled="loading"
          />
        </div>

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
          <label for="password">Kata Sandi (Min. 8 Karakter)</label>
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

        <div class="form-group" style="margin-bottom: 0;">
          <label for="password_confirmation">Ulangi Kata Sandi</label>
          <input 
            id="password_confirmation" 
            v-model="passwordConfirmation" 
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
          <span v-if="loading">Mendaftarkan...</span>
          <span v-else>Daftar Sekarang</span>
        </button>
      </form>

      <div style="text-align: center; font-size: 0.85rem; color: var(--text-secondary);">
        Sudah memiliki akun?
        <router-link :to="{ name: 'login' }" style="color: var(--accent-gold); font-weight: 600; text-decoration: underline;">
          Masuk Disini
        </router-link>
      </div>
    </div>
  </div>
</template>
