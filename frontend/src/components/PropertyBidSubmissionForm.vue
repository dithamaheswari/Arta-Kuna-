<script setup>
import { onMounted, onUnmounted, ref, computed, watch } from 'vue'
import { usePropertyAuctionStore } from '../stores/auction'
import { usePropertyNotificationStore } from '../stores/notifications'

const props = defineProps({
  propertyId: {
    type: Number,
    required: true
  },
  currentHighestBid: {
    type: [Number, String],
    required: true
  },
  bidIncrement: {
    type: [Number, String],
    required: true
  }
})

const emit = defineEmits(['bidSuccess'])

const auctionStore = usePropertyAuctionStore()
const notificationStore = usePropertyNotificationStore()

const rawBidAmount = ref('')
const loading = ref(false)
const errorMsg = ref('')

const minBidAmount = computed(() => {
  return parseFloat(props.currentHighestBid) + parseFloat(props.bidIncrement)
})

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(val)
}

// Reset errors when values change
watch(() => props.currentHighestBid, () => {
  errorMsg.value = ''
  // Pre-fill input with recommended minimum bid
  rawBidAmount.value = minBidAmount.value
})

onMounted(() => {
  rawBidAmount.value = minBidAmount.value
})

const submitBid = async () => {
  errorMsg.value = ''
  const bidValue = parseFloat(rawBidAmount.value)

  if (isNaN(bidValue)) {
    errorMsg.value = 'Jumlah penawaran wajib diisi dengan angka.'
    return
  }

  if (bidValue < minBidAmount.value) {
    errorMsg.value = `Jumlah penawaran minimal adalah ${formatCurrency(minBidAmount.value)}`
    return
  }

  loading.value = true
  try {
    const response = await auctionStore.placeBid(props.propertyId, bidValue)
    notificationStore.add('Penawaran Anda berhasil diajukan!', 'success', 'Bid Berhasil')
    emit('bidSuccess', bidValue)
  } catch (err) {
    errorMsg.value = err.response?.data?.message || 'Gagal mengajukan penawaran.'
    notificationStore.add(errorMsg.value, 'error', 'Bid Gagal')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="glass-panel" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1rem;">
    <h3 style="font-size: 1.1rem; border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 0.5rem; color: var(--accent-gold);">
      Ajukan Penawaran
    </h3>
    
    <div style="display: flex; flex-direction: column; gap: 0.25rem;">
      <span class="price-label">Rekomendasi Penawaran Minimal:</span>
      <span style="font-weight: 700; font-size: 1.05rem; color: var(--text-primary);">
        {{ formatCurrency(minBidAmount) }}
      </span>
    </div>

    <form @submit.prevent="submitBid" style="display: flex; flex-direction: column; gap: 0.75rem;">
      <div class="form-group" style="margin-bottom: 0;">
        <label for="bid_amount">Nominal Penawaran (IDR)</label>
        <div style="position: relative; display: flex; align-items: center;">
          <span style="position: absolute; left: 1rem; font-weight: 600; color: var(--text-muted);">Rp</span>
          <input
            id="bid_amount"
            v-model.number="rawBidAmount"
            type="number"
            class="input-control"
            style="padding-left: 2.5rem;"
            placeholder="Masukkan nominal bid..."
            required
            :disabled="loading"
          />
        </div>
      </div>

      <span v-if="errorMsg" style="color: var(--status-ended); font-size: 0.8rem; font-weight: 500;">
        {{ errorMsg }}
      </span>

      <button type="submit" class="btn btn-primary" style="width: 100%;" :disabled="loading">
        <span v-if="loading">Mengajukan...</span>
        <span v-else>Kirim Penawaran Teratas</span>
      </button>
    </form>
  </div>
</template>
