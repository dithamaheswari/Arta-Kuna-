import { defineStore } from 'pinia'

export const usePropertyNotificationStore = defineStore('notifications', {
  state: () => ({
    notifications: [],
  }),
  actions: {
    add(message, type = 'info', title = 'Pemberitahuan') {
      const id = Date.now() + Math.random().toString(36).substr(2, 9)
      this.notifications.push({ id, message, type, title })

      // Auto remove after 5 seconds
      setTimeout(() => {
        this.remove(id)
      }, 5000)
    },
    remove(id) {
      this.notifications = this.notifications.filter((n) => n.id !== id)
    },
  },
})
