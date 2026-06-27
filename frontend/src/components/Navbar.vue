<script setup>
import { usePropertyAuthStore } from '../stores/auth'
import { useRouter } from 'vue-router'

const authStore = usePropertyAuthStore()
const router = useRouter()

const handleLogout = async () => {
  await authStore.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <header class="navbar">
    <div class="nav-container">
      <router-link :to="{ name: 'catalog' }" class="nav-logo">
        Arta <span>Kuna</span>
      </router-link>

      <nav style="display: flex; align-items: center; gap: 2rem;">
        <ul class="nav-links">
          <li>
            <router-link :to="{ name: 'catalog' }" class="nav-link">Katalog Koleksi</router-link>
          </li>
          <li v-if="authStore.isAuthenticated">
            <router-link :to="{ name: 'dashboard' }" class="nav-link">Dashboard Saya</router-link>
          </li>
        </ul>

        <div class="nav-auth">
          <template v-if="authStore.isAuthenticated">
            <div style="display: flex; flex-direction: column; text-align: right;">
              <span style="font-size: 0.85rem; font-weight: 600; color: var(--text-primary);">
                {{ authStore.user?.name }}
              </span>
              <span style="font-size: 0.7rem; color: var(--accent-gold);">
                Kolektor
              </span>
            </div>
            <button @click="handleLogout" class="btn btn-secondary" style="padding: 0.45rem 0.9rem; font-size: 0.8rem;">
              Logout
            </button>
          </template>
          <template v-else>
            <router-link :to="{ name: 'login' }" class="btn btn-secondary" style="padding: 0.45rem 0.9rem; font-size: 0.8rem;">
              Masuk
            </router-link>
            <router-link :to="{ name: 'register' }" class="btn btn-primary" style="padding: 0.45rem 0.9rem; font-size: 0.8rem;">
              Daftar
            </router-link>
          </template>
        </div>
      </nav>
    </div>
  </header>
</template>
