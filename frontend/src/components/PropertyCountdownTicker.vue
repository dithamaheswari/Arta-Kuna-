<script setup>
import { ref, onMounted, onUnmounted, computed, watch } from 'vue'

const props = defineProps({
  startAt: {
    type: String,
    required: true
  },
  endAt: {
    type: String,
    required: true
  },
  status: {
    type: String,
    required: true
  }
})

const days = ref(0)
const hours = ref(0)
const minutes = ref(0)
const seconds = ref(0)
const label = ref('')
const isOver = ref(false)
let intervalId = null

const calculateTime = () => {
  const now = new Date()
  const start = new Date(props.startAt)
  const end = new Date(props.endAt)

  let diff = 0

  if (props.status === 'ended') {
    label.value = 'Lelang Berakhir'
    diff = 0
    isOver.value = true
  } else if (now < start) {
    label.value = 'Dimulai Dalam:'
    diff = start - now
    isOver.value = false
  } else if (now >= start && now <= end) {
    label.value = 'Waktu Tersisa:'
    diff = end - now
    isOver.value = false
  } else {
    label.value = 'Lelang Berakhir'
    diff = 0
    isOver.value = true
  }

  if (diff <= 0) {
    days.value = 0
    hours.value = 0
    minutes.value = 0
    seconds.value = 0
    isOver.value = true
  } else {
    days.value = Math.floor(diff / (1000 * 60 * 60 * 24))
    hours.value = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60))
    minutes.value = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60))
    seconds.value = Math.floor((diff % (1000 * 60)) / 1000)
  }
}

onMounted(() => {
  calculateTime()
  intervalId = setInterval(calculateTime, 1000)
})

onUnmounted(() => {
  if (intervalId) clearInterval(intervalId)
})

// Recalculate if dates change
watch(() => [props.startAt, props.endAt, props.status], calculateTime)
</script>

<template>
  <div class="countdown-container">
    <span class="price-label">{{ label }}</span>
    <div v-if="!isOver" class="countdown-digits">
      <div class="countdown-segment" v-if="days > 0">
        <span class="countdown-number">{{ days }}</span>
        <span class="countdown-label">Hari</span>
      </div>
      <div class="countdown-segment">
        <span class="countdown-number">{{ String(hours).padStart(2, '0') }}</span>
        <span class="countdown-label">Jam</span>
      </div>
      <div class="countdown-segment">
        <span class="countdown-number">{{ String(minutes).padStart(2, '0') }}</span>
        <span class="countdown-label">Menit</span>
      </div>
      <div class="countdown-segment">
        <span class="countdown-number">{{ String(seconds).padStart(2, '0') }}</span>
        <span class="countdown-label">Detik</span>
      </div>
    </div>
    <div v-else class="countdown-digits">
      <span class="badge badge-ended" style="font-size: 1rem; padding: 0.5rem 1rem;">CLOSED</span>
    </div>
  </div>
</template>
