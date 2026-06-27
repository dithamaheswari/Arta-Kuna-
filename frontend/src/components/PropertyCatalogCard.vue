<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'

const props = defineProps({
  property: {
    type: Object,
    required: true
  }
})

const router = useRouter()

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(val)
}

// Mengganti fallback image ke objek seni/barang koleksi umum jika tidak ada gallery
const mainImage = computed(() => {
  if (props.property.galleries && props.property.galleries.length > 0) {
    return props.property.galleries[0].image_path
  }
  return 'https://images.unsplash.com/photo-1579783902614-a3fb3927b6a5?auto=format&fit=crop&w=600&q=80'
})

// Mengubah propertyTypeLabel menjadi categoryLabel sesuai dengan enum database baru
const categoryLabel = computed(() => {
  const categories = {
    art: 'Art / Seni',
    craft: 'Kerajinan',
    textile: 'Kain / Tenun',
    jewelry: 'Perhiasan',
    antique: 'Barang Antik',
    instrument: 'Alat Musik',
    ceremony: 'Alat Adat',
    other: 'Lainnya'
  }
  return categories[props.property.category] || props.property.category
})

const navigateToDetail = () => {
  router.push({ name: 'detail', params: { id: props.property.id } })
}
</script>

<template>
  <div class="glass-panel property-card" @click="navigateToDetail">
    <div class="property-image-container">
      <img :src="mainImage" alt="Item image" />
      <div class="property-badges-overlay">
        <span class="badge" :class="'badge-' + property.status">
          {{ property.status }}
        </span>
        <span class="badge badge-gold">
          {{ property.condition }}
        </span>
      </div>
    </div>
    
    <div class="property-card-content">
      <h3 class="property-card-title">{{ property.title }}</h3>
      
      <div class="property-card-specs" style="gap: 0.8rem; font-size: 0.85rem; color: var(--text-secondary);">
        <span style="display: flex; align-items: center; gap: 0.25rem;">
          <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h10v10H7z"/>
          </svg>
          {{ categoryLabel }}
        </span>
        <span v-if="property.weight">
          {{ property.weight }} kg
        </span>
        <span v-if="property.dimensions" style="white-space: nowrap;">
          Dimensi: {{ property.dimensions }}
        </span>
      </div>

      <div class="property-card-location">
        <svg style="width: 14px; height: 14px; flex-shrink: 0;" fill="currentColor" viewBox="0 0 24 24">
          <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
        </svg>
        {{ property.origin || 'Asal tidak ditentukan' }}
      </div>

      <div class="property-card-divider"></div>

      <div class="property-card-price-box">
        <div style="display: flex; flex-direction: column;">
          <span class="price-label">Penawaran Tertinggi</span>
          <span class="price-amount">{{ formatCurrency(property.current_highest_bid) }}</span>
        </div>
        <span class="btn btn-primary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;">LIHAT</span>
      </div>
    </div>
  </div>
</template>