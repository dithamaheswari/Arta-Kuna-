<script setup>
import Navbar from './components/Navbar.vue'
import { usePropertyNotificationStore } from './stores/notifications'

const notificationStore = usePropertyNotificationStore()
</script>

<template>
  <div class="luxury-app">
    <!-- Navbar Header -->
    <Navbar />

    <!-- Main Views Router -->
    <router-view v-slot="{ Component }">
      <transition name="fade" mode="out-in">
        <component :is="Component" />
      </transition>
    </router-view>

    <!-- Toast Notifications Stack -->
    <div class="toast-container">
      <div
        v-for="toast in notificationStore.notifications"
        :key="toast.id"
        class="toast-card"
        :class="toast.type"
      >
        <div class="toast-header">
          <span class="toast-title">{{ toast.title }}</span>
          <button @click="notificationStore.remove(toast.id)" class="toast-close">&times;</button>
        </div>
        <div class="toast-body">{{ toast.message }}</div>
      </div>
    </div>
  </div>
</template>

<style>
/* Page Transition Animations */
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.fade-enter-from {
  opacity: 0;
  transform: translateY(4px);
}

.fade-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}
</style>
