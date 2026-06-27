<script setup>
import { computed } from 'vue'

const props = defineProps({
  winnerName: {
    type: String,
    default: null
  },
  finalPrice: {
    type: [Number, String],
    required: true
  }
})

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(parseFloat(val))
}
</script>

<template>
  <div class="sold-banner">
    <div class="sold-title">Lelang Selesai</div>
    
    <div v-if="winnerName" style="display: flex; flex-direction: column; gap: 0.25rem; margin-top: 0.5rem;">
      <span style="font-size: 0.85rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.05em;">Pemenang Lelang</span>
      <span style="font-size: 1.35rem; font-family: var(--font-heading); font-weight: 800; color: #fff;">
        🏆 {{ winnerName }}
      </span>
      <span style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 0.25rem;">
        Terjual Seharga: <strong style="color: var(--accent-gold-hover);">{{ formatCurrency(finalPrice) }}</strong>
      </span>
    </div>
    
    <div v-else style="margin-top: 0.5rem; color: var(--text-secondary); font-size: 0.95rem;">
      Lelang berakhir tanpa ada penawaran.
      <br />
      Harga Akhir: <strong style="color: var(--accent-gold-hover);">{{ formatCurrency(finalPrice) }}</strong>
    </div>
  </div>
</template>
