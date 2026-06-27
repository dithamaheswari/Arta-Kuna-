<script setup>
import { computed } from 'vue'

const props = defineProps({
  bids: {
    type: Array,
    default: () => []
  }
})

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(val)
}

const formatDate = (dateString) => {
  if (!dateString) return ''
  const date = new Date(dateString)
  return date.toLocaleTimeString('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit'
  })
}
</script>

<template>
  <div class="glass-panel" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1rem;">
    <h3 style="font-size: 1.1rem; border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 0.5rem; color: var(--accent-gold); display: flex; justify-content: space-between; align-items: center;">
      <span>Riwayat Penawaran</span>
      <span class="badge badge-active" style="font-size: 0.65rem;">LIVE Stream</span>
    </h3>

    <div v-if="bids.length === 0" style="text-align: center; padding: 2rem; color: var(--text-muted); font-size: 0.9rem;">
      Belum ada penawaran. Jadilah penawar pertama!
    </div>

    <div v-else class="bids-container">
      <div
        v-for="(bid, index) in bids"
        :key="bid.id || index"
        class="bid-item"
        :class="{ highest: index === 0 }"
      >
        <div class="bid-user-info">
          <span class="bidder-name">
            {{ bid.user?.name }}
            <span v-if="index === 0" style="font-size: 0.7rem; color: var(--accent-gold); margin-left: 0.25rem;">(Tertinggi)</span>
          </span>
          <span class="bid-time">{{ formatDate(bid.created_at) }}</span>
        </div>
        <div class="bid-price">
          {{ formatCurrency(bid.bid_amount) }}
        </div>
      </div>
    </div>
  </div>
</template>
