<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { usePropertyAuctionStore } from '../stores/auction'
import { usePropertyAuthStore } from '../stores/auth'
import { usePropertyNotificationStore } from '../stores/notifications'
import PropertyCountdownTicker from '../components/PropertyCountdownTicker.vue'
import PropertyBidSubmissionForm from '../components/PropertyBidSubmissionForm.vue'
import PropertyBidLiveStream from '../components/PropertyBidLiveStream.vue'
import PropertySoldBanner from '../components/PropertySoldBanner.vue'
import EchoClient from '../echo'

const route = useRoute()
const router = useRouter()
const auctionStore = usePropertyAuctionStore()
const authStore = usePropertyAuthStore()
const notificationStore = usePropertyNotificationStore()

const propertyId = parseInt(route.params.id)
const activeBidders = ref([]) // Diubah dari activeInvestors menjadi activeBidders
const activeImage = ref('')

const property = computed(() => auctionStore.currentProperty)

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(val)
}

const selectImage = (path) => {
  activeImage.value = path
}

const connectWebSockets = () => {
  // 1. Join Public Channel untuk Realtime Bids & Penutupan (Konteks diubah dari estate-room ke auction-room)
  EchoClient.channel(`estate-room.${propertyId}`)
    .listen('PropertyBidPlaced', (e) => {
      auctionStore.updateHighestBid(
        e.property_id,
        parseFloat(e.current_highest_bid),
        e.bids_count,
        e.latest_bids_list
      )
    })
    .listen('PropertyAuctionClosed', (e) => {
      auctionStore.setAuctionClosed(
        e.property_id,
        e.status,
        e.winner_name,
        parseFloat(e.final_price)
      )
    })

  // 2. Join Presence Channel untuk Menghitung Penawar Aktif (Diubah dari presence-estate ke presence-estate)
  if (authStore.isAuthenticated) {
    EchoClient.join(`presence-estate.${propertyId}`)
      .here((users) => {
        activeBidders.value = users
      })
      .joining((user) => {
        if (!activeBidders.value.some(u => u.id === user.id)) {
          activeBidders.value.push(user)
        }
      })
      .leaving((user) => {
        activeBidders.value = activeBidders.value.filter(u => u.id !== user.id)
      })

    // 3. Join Private Channel untuk Notifikasi Outbid (Diubah ke auction-user)
    EchoClient.private(`estate-user.alerts.${authStore.user.id}`)
      .listen('PropertyUserOutbid', (e) => {
        notificationStore.add(e.message, 'outbid', 'PERINGATAN OUTBID')
      })
  }
}

const disconnectWebSockets = () => {
  EchoClient.leave(`estate-room.${propertyId}`)
  if (authStore.isAuthenticated) {
    EchoClient.leave(`presence-estate.${propertyId}`)
    EchoClient.leave(`estate-user.alerts.${authStore.user.id}`)
  }
}

onMounted(async () => {
  try {
    await auctionStore.fetchPropertyDetails(propertyId)
    if (property.value && property.value.galleries && property.value.galleries.length > 0) {
      activeImage.value = property.value.galleries[0].image_path
    } else {
      activeImage.value = 'https://images.unsplash.com/photo-1579783902614-a3fb3927b6a5?auto=format&fit=crop&w=600&q=80'
    }
    connectWebSockets()
  } catch (err) {
    console.error('Failed fetching auction item details:', err)
  }
})

onUnmounted(() => {
  disconnectWebSockets()
})

const handleLocalBidSuccess = (newAmount) => {
  // Ditangani secara reaktif oleh broadcast Reverb
}

const buyNowLoading = ref(false)

const handleBuyNow = async () => {
  if (!property.value || !property.value.buy_now_price) return

  const confirmMsg = `Apakah Anda yakin ingin membeli barang "${property.value.title}" secara langsung seharga ${formatCurrency(property.value.buy_now_price)}? Tindakan ini akan segera menutup lelang.`
  
  if (!window.confirm(confirmMsg)) {
    return
  }

  buyNowLoading.value = true
  try {
    await auctionStore.buyNow(propertyId)
    notificationStore.add('Barang berhasil dibeli secara langsung!', 'success', 'Pembelian Sukses')
  } catch (err) {
    const errorText = err.response?.data?.message || 'Gagal memproses pembelian langsung.'
    notificationStore.add(errorText, 'error', 'Pembelian Gagal')
  } finally {
    buyNowLoading.value = false
  }
}

// Helper untuk penamaan kategori di UI
const categoryLabel = computed(() => {
  if (!property.value) return ''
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
  return categories[property.value.category] || property.value.category
})
</script>

<template>
  <div class="main-content">
    <div v-if="auctionStore.loading && !property" style="text-align: center; padding: 6rem;">
      <div class="presence-badge" style="font-size: 1.2rem;">
        <span class="presence-dot"></span>
        <span>Memuat detail koleksi lelang...</span>
      </div>
    </div>

    <div v-else-if="!property" class="glass-panel" style="text-align: center; padding: 4rem;">
      <h3 style="color: var(--text-secondary); margin-bottom: 0.5rem;">Barang Tidak Ditemukan</h3>
      <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.5rem;">
        Halaman lelang produk tidak dapat dimuat atau telah dihapus oleh pemiliknya.
      </p>
      <router-link :to="{ name: 'catalog' }" class="btn btn-primary">Kembali ke Katalog</router-link>
    </div>

    <div v-else style="display: flex; flex-direction: column; gap: 2rem;">
      <div>
        <router-link :to="{ name: 'catalog' }" style="color: var(--accent-gold); font-size: 0.9rem; display: inline-flex; align-items: center; gap: 0.25rem; margin-bottom: 0.5rem; font-weight: 500;">
          ← Kembali ke Katalog
        </router-link>
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
          <h1 style="font-size: 2.25rem; font-weight: 800; line-height: 1.2; max-width: 800px;">
            {{ property.title }}
          </h1>
          <div style="display: flex; gap: 0.75rem;">
            <span class="badge" :class="'badge-' + property.status">{{ property.status }}</span>
            <span class="badge badge-gold">{{ property.condition }}</span>
          </div>
        </div>
        <p v-if="property.status === 'active'" style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.5rem;">
          🟢 <span style="color: var(--status-active); font-weight: 600;">{{ activeBidders.length }} penawar</span> sedang melihat item ini.
        </p>
      </div>

      <PropertySoldBanner 
        v-if="property.status === 'ended'" 
        :winner-name="property.winner?.name" 
        :final-price="property.current_highest_bid" 
      />

      <div class="detail-layout">
        <div class="detail-main">
          <div class="gallery-showcase">
            <div class="gallery-main">
              <img :src="activeImage" alt="Item main view" />
            </div>
            <div class="gallery-thumbs" v-if="property.galleries && property.galleries.length > 1">
              <div
                v-for="img in property.galleries"
                :key="img.id"
                class="gallery-thumb"
                :class="{ active: activeImage === img.image_path }"
                @click="selectImage(img.image_path)"
              >
                <img :src="img.image_path" style="width:100%; height:100%; object-fit:cover;" />
              </div>
            </div>
          </div>

          <div class="glass-panel" style="display: flex; flex-direction: column; gap: 1rem;">
            <h3 style="font-size: 1.25rem; border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 0.5rem; color: var(--accent-gold);">
              Deskripsi & Histori Koleksi
            </h3>
            <p style="color: var(--text-secondary); line-height: 1.6; white-space: pre-line;">
              {{ property.description }}
            </p>
          </div>

          <div class="glass-panel" style="display: flex; flex-direction: column; gap: 1rem;">
            <h3 style="font-size: 1.25rem; border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 0.5rem; color: var(--accent-gold);">
              Spesifikasi Produk
            </h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem;">
              <div>
                <span class="price-label">Kategori</span>
                <p style="font-weight: 600; font-size: 1.05rem; margin-top: 0.25rem;">
                  {{ categoryLabel }}
                </p>
              </div>
              <div>
                <span class="price-label">Kondisi Barang</span>
                <p style="font-weight: 600; font-size: 1.05rem; color: var(--accent-gold); margin-top: 0.25rem;">
                  {{ property.condition }}
                </p>
              </div>
              <div v-if="property.weight">
                <span class="price-label">Berat Massa</span>
                <p style="font-weight: 600; font-size: 1.05rem; margin-top: 0.25rem;">
                  {{ property.weight }} kg
                </p>
              </div>
              <div v-if="property.dimensions">
                <span class="price-label">Dimensi / Ukuran</span>
                <p style="font-weight: 600; font-size: 1.05rem; margin-top: 0.25rem;">
                  {{ property.dimensions }}
                </p>
              </div>
              <div v-if="property.origin" style="grid-column: span 2;">
                <span class="price-label">Asal Daerah</span>
                <p style="font-weight: 500; font-size: 0.95rem; color: var(--text-secondary); margin-top: 0.25rem;">
                  {{ property.origin }}
                </p>
              </div>
              <div v-if="property.pickup_address" style="grid-column: span 2;">
                <span class="price-label">Lokasi Pengambilan Barang (Pickup)</span>
                <p style="font-weight: 500; font-size: 0.95rem; color: var(--text-secondary); margin-top: 0.25rem; line-height: 1.4;">
                  {{ property.pickup_address }}
                </p>
              </div>
            </div>
          </div>
        </div>

        <div class="detail-sidebar">
          <div class="glass-panel" style="display: flex; flex-direction: column; gap: 1rem; text-align: center;">
            <PropertyCountdownTicker
              :start-at="property.start_at"
              :end-at="property.end_at"
              :status="property.status"
            />

            <div class="property-card-divider"></div>

            <div style="display: flex; justify-content: space-between; align-items: center;">
              <span class="price-label">Harga Pembukaan:</span>
              <span style="font-weight: 600; font-size: 1.1rem; color: var(--text-secondary);">
                {{ formatCurrency(property.starting_price) }}
              </span>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center;">
              <span class="price-label">Kelipatan Bid Minimal:</span>
              <span style="font-weight: 600; font-size: 1.1rem; color: var(--accent-gold);">
                + {{ formatCurrency(property.bid_increment) }}
              </span>
            </div>
            <div v-if="property.buy_now_price" style="display: flex; justify-content: space-between; align-items: center;">
              <span class="price-label">Beli Langsung (Buy Now):</span>
              <span style="font-weight: 800; font-size: 1.1rem; color: var(--status-active);">
                {{ formatCurrency(property.buy_now_price) }}
              </span>
            </div>
          </div>

          <template v-if="property.status === 'active'">
            <PropertyBidSubmissionForm
              v-if="authStore.isAuthenticated"
              :property-id="property.id"
              :current-highest-bid="property.current_highest_bid"
              :bid-increment="property.bid_increment"
              @bid-success="handleLocalBidSuccess"
            />
            <div v-else class="glass-panel" style="text-align: center; padding: 2rem; display: flex; flex-direction: column; gap: 1rem;">
              <p style="color: var(--text-secondary); font-size: 0.95rem;">
                Silakan masuk dengan akun Anda untuk mengajukan penawaran harga koleksi ini.
              </p>
              <router-link :to="{ name: 'login' }" class="btn btn-primary" style="width: 100%;">
                Masuk Untuk Bid
              </router-link>
            </div>
          </template>

          <template v-if="property && property.status === 'active' && property.buy_now_price && authStore.isAuthenticated && property.user_id !== authStore.user?.id">
            <div class="glass-panel" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1rem; border: 1px solid rgba(16, 185, 129, 0.2); margin-top: 1rem;">
              <h3 style="font-size: 1.1rem; border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 0.5rem; color: var(--status-active);">
                Beli Langsung (Buy Now)
              </h3>
              <p style="color: var(--text-secondary); font-size: 0.9rem; line-height: 1.5;">
                Dapatkan koleksi produk seni ini secara instan seharga tetap tanpa harus bersaing dengan peserta lelang lain.
              </p>
              <div style="display: flex; justify-content: space-between; align-items: center;">
                <span class="price-label">Harga Beli:</span>
                <span style="font-weight: 800; font-size: 1.25rem; color: var(--status-active);">
                  {{ formatCurrency(property.buy_now_price) }}
                </span>
              </div>
              <button 
                @click="handleBuyNow" 
                class="btn" 
                style="background: var(--status-active); color: white; width: 100%; border: none; padding: 0.75rem; font-weight: 600; cursor: pointer; border-radius: 6px;"
                :disabled="buyNowLoading"
              >
                <span v-if="buyNowLoading">Memproses Pembelian...</span>
                <span v-else>Beli Sekarang</span>
              </button>
            </div>
          </template>

          <PropertyBidLiveStream :bids="property.bids" />
        </div>
      </div>
    </div>
  </div>
</template>