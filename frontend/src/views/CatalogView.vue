<script setup>
import { ref, onMounted, watch } from 'vue'
import { usePropertyAuctionStore } from '../stores/auction'
import PropertyCatalogCard from '../components/PropertyCatalogCard.vue'

const auctionStore = usePropertyAuctionStore()

const searchKeyword = ref('')
const selectedCategory = ref('')

const fetchCatalog = () => {
  auctionStore.fetchProperties()
}

onMounted(() => {
  fetchCatalog()
})

const filteredProperties = ref([])

// Sinkronisasi filter dengan skema database baru
watch([() => auctionStore.properties, searchKeyword, selectedCategory], () => {
  let list = [...auctionStore.properties]
  
  if (searchKeyword.value) {
    const k = searchKeyword.value.toLowerCase()
    // Menggunakan p.origin atau p.pickup_address karena p.location_address sudah tidak ada
    list = list.filter(p => 
      p.title.toLowerCase().includes(k) || 
      (p.origin && p.origin.toLowerCase().includes(k)) ||
      (p.pickup_address && p.pickup_address.toLowerCase().includes(k))
    )
  }
  
  if (selectedCategory.value) {
    // Diubah dari property_type menjadi category
    list = list.filter(p => p.category === selectedCategory.value)
  }
  
  filteredProperties.value = list
}, { immediate: true })
</script>

<template>
  <div class="main-content">
    <div style="text-align: center; margin-bottom: 3rem;">
      <h1 style="font-size: 2.75rem; margin-bottom: 0.5rem;">Cari Barang Koleksi & Seni di Bali</h1>
      <p style="color: var(--text-secondary); max-width: 600px; margin: 0 auto;">
        Ikuti lelang online produk seni, kerajinan, kain tenun, dan barang antik premium secara transparan, aman, dan real-time.
      </p>
    </div>

    <div class="glass-panel" style="margin-bottom: 2rem; display: flex; flex-wrap: wrap; gap: 1.5rem; justify-content: space-between; align-items: center;">
      <div style="flex-grow: 1; min-width: 280px; display: flex; gap: 1rem;">
        <input 
          v-model="searchKeyword" 
          type="text" 
          class="input-control" 
          placeholder="Cari asal daerah atau nama barang... (Ubud, Gianyar, Kamasan)" 
        />
      </div>
      
      <div style="display: flex; gap: 1rem; width: 100%; max-width: 300px;">
        <select v-model="selectedCategory" class="input-control">
          <option value="">Semua Kategori</option>
          <option value="art">Art (Seni Lukis/Pahat)</option>
          <option value="craft">Craft (Kerajinan Tangan)</option>
          <option value="textile">Textile (Tenun/Kain)</option>
          <option value="jewelry">Jewelry (Perhiasan)</option>
          <option value="antique">Antique (Barang Antik)</option>
          <option value="instrument">Instrument (Alat Musik)</option>
          <option value="ceremony">Ceremony (Perlengkapan Adat)</option>
          <option value="other">Lainnya</option>
        </select>
      </div>
    </div>

    <div v-if="auctionStore.loading" style="text-align: center; padding: 4rem;">
      <div class="presence-badge" style="font-size: 1.2rem;">
        <span class="presence-dot"></span>
        <span>Memuat data lelang...</span>
      </div>
    </div>

    <div v-else-if="filteredProperties.length === 0" class="glass-panel" style="text-align: center; padding: 4rem;">
      <h3 style="color: var(--text-secondary); margin-bottom: 0.5rem;">Tidak Ada Lelang Aktif</h3>
      <p style="color: var(--text-muted); font-size: 0.9rem;">
        Saat ini tidak ada produk lelang aktif yang cocok dengan kriteria pencarian Anda.
      </p>
    </div>

    <div v-else class="grid-catalog">
      <PropertyCatalogCard 
        v-for="property in filteredProperties" 
        :key="property.id" 
        :property="property" 
      />
    </div>
  </div>
</template>