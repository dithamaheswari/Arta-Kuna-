<script setup>
import { ref, onMounted, computed } from 'vue'
import { usePropertyAuctionStore } from '../stores/auction'
import { usePropertyNotificationStore } from '../stores/notifications'

const auctionStore = usePropertyAuctionStore()
const notificationStore = usePropertyNotificationStore()

const activeTab = ref('list') // list, create, edit
const fileInput = ref(null)

// Form Fields disesuaikan dengan database baru
const form = ref({
  id: null,
  title: '',
  description: '',
  category: 'art', // Default category sesuai isi enum
  condition: 'Good',
  weight: '',
  dimensions: '',
  origin: '',
  pickup_address: '',
  starting_price: '',
  bid_increment: '',
  buy_now_price: '',
  start_at: '',
  end_at: '',
})

const selectedFiles = ref([])

onMounted(() => {
  auctionStore.fetchMyProperties()
})

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(val)
}

const handleFileChange = (e) => {
  selectedFiles.value = Array.from(e.target.files)
}

// Menyesuaikan opsi reset form
const resetForm = () => {
  form.value = {
    id: null,
    title: '',
    description: '',
    category: 'art',
    condition: 'Good',
    weight: '',
    dimensions: '',
    origin: '',
    pickup_address: '',
    starting_price: '',
    bid_increment: '',
    buy_now_price: '',
    start_at: '',
    end_at: '',
  }
  selectedFiles.value = []
  if (fileInput.value) fileInput.value.value = ''
}

const handleSubmit = async () => {
  const formData = new FormData()
  formData.append('title', form.value.title)
  formData.append('description', form.value.description)
  formData.append('category', form.value.category)
  formData.append('condition', form.value.condition)
  
  if (form.value.weight) formData.append('weight', form.value.weight)
  if (form.value.dimensions) formData.append('dimensions', form.value.dimensions)
  if (form.value.origin) formData.append('origin', form.value.origin)
  if (form.value.pickup_address) formData.append('pickup_address', form.value.pickup_address)
  
  formData.append('starting_price', form.value.starting_price)
  formData.append('bid_increment', form.value.bid_increment)
  if (form.value.buy_now_price) {
    formData.append('buy_now_price', form.value.buy_now_price)
  }
  
  // Format dates to Laravel ISO format
  formData.append('start_at', new Date(form.value.start_at).toISOString().slice(0, 19).replace('T', ' '))
  formData.append('end_at', new Date(form.value.end_at).toISOString().slice(0, 19).replace('T', ' '))

  selectedFiles.value.forEach((file) => {
    formData.append('images[]', file)
  })

  try {
    if (activeTab.value === 'create') {
      await auctionStore.createProperty(formData)
      notificationStore.add('Draf lelang barang berhasil didaftarkan!', 'success', 'Berhasil')
    } else {
      formData.append('_method', 'PUT')
      await auctionStore.updateProperty(form.value.id, formData)
      notificationStore.add('Detail lelang barang berhasil diperbarui!', 'success', 'Berhasil')
    }
    resetForm()
    activeTab.value = 'list'
    auctionStore.fetchMyProperties()
  } catch (err) {
    const errorMsg = err.response?.data?.message || 'Gagal menyimpan lelang'
    notificationStore.add(errorMsg, 'error', 'Penyimpanan Gagal')
  }
}

// Menyesuaikan pemetaan data saat aksi edit dipicu
const editProperty = (property) => {
  form.value = {
    id: property.id,
    title: property.title,
    description: property.description,
    category: property.category,
    condition: property.condition,
    weight: property.weight || '',
    dimensions: property.dimensions || '',
    origin: property.origin || '',
    pickup_address: property.pickup_address || '',
    starting_price: property.starting_price,
    bid_increment: property.bid_increment,
    buy_now_price: property.buy_now_price || '',
    start_at: new Date(property.start_at).toISOString().slice(0, 16),
    end_at: new Date(property.end_at).toISOString().slice(0, 16),
  }
  activeTab.value = 'edit'
}

const deleteProperty = async (id) => {
  if (confirm('Apakah Anda yakin ingin menghapus barang lelang ini?')) {
    try {
      await auctionStore.deleteProperty(id)
      notificationStore.add('Lelang berhasil dihapus.', 'success', 'Berhasil')
    } catch (err) {
      const errorMsg = err.response?.data?.message || 'Gagal menghapus produk'
      notificationStore.add(errorMsg, 'error', 'Penghapusan Gagal')
    }
  }
}

// Label Helper untuk merender nama Kategori di dalam list table
const getCategoryLabel = (category) => {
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
  return categories[category] || category
}
</script>

<template>
  <div class="main-content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
      <div>
        <h1 style="font-size: 2.25rem;">Dashboard Lelang</h1>
        <p style="color: var(--text-secondary); font-size: 0.95rem;">
          Kelola barang koleksi dan produk seni yang Anda daftarkan untuk lelang.
        </p>
      </div>

      <div style="display: flex; gap: 1rem;">
        <button 
          @click="activeTab = 'list'" 
          class="btn" 
          :class="activeTab === 'list' ? 'btn-primary' : 'btn-secondary'"
        >
          Barang Saya
        </button>
        
        <button 
          @click="activeTab = 'create'; resetForm()" 
          class="btn" 
          :class="activeTab === 'create' ? 'btn-primary' : 'btn-secondary'"
        >
          + Daftarkan Barang
        </button>
      </div>
    </div>

    <div v-if="activeTab === 'list'">
      <div v-if="auctionStore.loading" style="text-align: center; padding: 4rem;">
        <div class="presence-badge">
          <span class="presence-dot"></span>
          <span>Memuat data...</span>
        </div>
      </div>

      <div v-else-if="auctionStore.myProperties.length === 0" class="glass-panel" style="text-align: center; padding: 4rem;">
        <h3 style="color: var(--text-secondary); margin-bottom: 0.5rem;">Belum Ada Barang Lelang</h3>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.5rem;">
          Anda belum mendaftarkan produk lelang apa pun. Mulai dengan mendaftarkan koleksi pertama Anda.
        </p>
        <button @click="activeTab = 'create'" class="btn btn-primary">Daftarkan Barang</button>
      </div>

      <div v-else class="glass-panel" style="overflow-x: auto; padding: 0.5rem;">
        <table class="dashboard-table">
          <thead>
            <tr>
              <th>Barang / Koleksi</th>
              <th>Kategori</th>
              <th>Kondisi</th>
              <th>Harga Mulai</th>
              <th>Mulai</th>
              <th>Berakhir</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="prop in auctionStore.myProperties" :key="prop.id">
              <td>
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                  <img 
                    :src="prop.galleries[0]?.image_path || 'https://images.unsplash.com/photo-1579783902614-a3fb3927b6a5?auto=format&fit=crop&w=60&q=80'" 
                    style="width: 50px; height: 40px; object-fit: cover; border-radius: 4px;"
                  />
                  <div style="display: flex; flex-direction: column;">
                    <router-link :to="{ name: 'detail', params: { id: prop.id } }" style="font-weight: 600; color: var(--text-primary);" class="table-title-link">
                      {{ prop.title }}
                    </router-link>
                    <span style="font-size: 0.75rem; color: var(--text-muted);">{{ prop.origin || 'Asal tidak diisi' }}</span>
                  </div>
                </div>
              </td>
              <td><span class="badge badge-gold">{{ getCategoryLabel(prop.category) }}</span></td>
              <td><span style="font-size: 0.85rem;">{{ prop.condition }}</span></td>
              <td><strong style="color: var(--accent-gold);">{{ formatCurrency(prop.starting_price) }}</strong></td>
              <td><span style="font-size: 0.8rem; color: var(--text-secondary);">{{ new Date(prop.start_at).toLocaleDateString('id-ID') }}</span></td>
              <td><span style="font-size: 0.8rem; color: var(--text-secondary);">{{ new Date(prop.end_at).toLocaleDateString('id-ID') }}</span></td>
              <td><span class="badge" :class="'badge-' + prop.status">{{ prop.status }}</span></td>
              <td>
                <div style="display: flex; gap: 0.5rem;" v-if="prop.status === 'scheduled'">
                  <button @click="editProperty(prop)" class="btn btn-secondary" style="padding: 0.35rem 0.65rem; font-size: 0.75rem;">
                    Edit
                  </button>
                  <button @click="deleteProperty(prop.id)" class="btn btn-danger" style="padding: 0.35rem 0.65rem; font-size: 0.75rem;">
                    Hapus
                  </button>
                </div>
                <span v-else style="font-size: 0.75rem; color: var(--text-muted); font-style: italic;">
                  No actions (lelang berjalan/telah usai)
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div v-else class="glass-panel" style="max-width: 800px; margin: 0 auto;">
      <h2 style="font-size: 1.5rem; margin-bottom: 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 0.5rem; color: var(--accent-gold);">
        {{ activeTab === 'create' ? 'Daftarkan Barang Lelang Baru' : 'Edit Detail Lelang' }}
      </h2>

      <form @submit.prevent="handleSubmit" style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="form-group">
          <label>Nama / Judul Barang Lelang</label>
          <input v-model="form.title" type="text" class="input-control" placeholder="Contoh: Keris Kamasan Kuno Abad ke-18" required />
        </div>

        <div class="form-group">
          <label>Deskripsi Detail</label>
          <textarea v-model="form.description" class="input-control" rows="4" placeholder="Detail histori, material pembuatan, cerita latar belakang produk..." required></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Kategori Barang</label>
            <select v-model="form.category" class="input-control">
              <option value="art">Art (Seni Lukis/Pahat)</option>
              <option value="craft">Craft (Kerajinan Tangan)</option>
              <option value="textile">Textile (Kain/Tenun)</option>
              <option value="jewelry">Jewelry (Perhiasan)</option>
              <option value="antique">Antique (Barang Antik)</option>
              <option value="instrument">Instrument (Alat Musik)</option>
              <option value="ceremony">Ceremony (Perlengkapan Adat)</option>
              <option value="other">Lainnya</option>
            </select>
          </div>
          <div class="form-group">
            <label>Kondisi</label>
            <input v-model="form.condition" type="text" class="input-control" placeholder="Contoh: Sempurna, Ada sedikit lecet" required />
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Berat Barang (kg, Opsional)</label>
            <input v-model="form.weight" type="number" step="0.01" class="input-control" placeholder="Contoh: 1.25" />
          </div>
          <div class="form-group">
            <label>Dimensi / Ukuran (Opsional)</label>
            <input v-model="form.dimensions" type="text" class="input-control" placeholder="Contoh: 40cm x 20cm x 15cm" />
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Asal Daerah Barang (Opsional)</label>
            <input v-model="form.origin" type="text" class="input-control" placeholder="Contoh: Ubud, Gianyar" />
          </div>
        </div>

        <div class="form-group">
          <label>Alamat Pengambilan Lokasi (Pickup Address)</label>
          <textarea v-model="form.pickup_address" class="input-control" rows="2" placeholder="Alamat lengkap untuk keperluan pengiriman/pengambilan barang setelah lelang selesai..."></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Harga Awal (Starting Price IDR)</label>
            <input v-model="form.starting_price" type="number" class="input-control" placeholder="Nominal Rp" required />
          </div>
          <div class="form-group">
            <label>Kelipatan Penawaran Minimal (Increment IDR)</label>
            <input v-model="form.bid_increment" type="number" class="input-control" placeholder="Nominal Rp" required />
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Harga Beli Langsung (Buy Now Price IDR, Opsional)</label>
            <input v-model="form.buy_now_price" type="number" class="input-control" placeholder="Kosongkan jika tidak ada" />
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Waktu Mulai Lelang</label>
            <input v-model="form.start_at" type="datetime-local" class="input-control" required />
          </div>
          <div class="form-group">
            <label>Waktu Berakhir Lelang</label>
            <input v-model="form.end_at" type="datetime-local" class="input-control" required />
          </div>
        </div>

        <div class="form-group">
          <label>Upload Foto Galeri Barang (Multi-upload)</label>
          <input 
            type="file" 
            ref="fileInput"
            class="input-control" 
            multiple 
            accept="image/*" 
            @change="handleFileChange"
            :required="activeTab === 'create'"
          />
          <span style="font-size: 0.75rem; color: var(--text-muted);">
            Format gambar didukung: jpeg, png, jpg, webp (Maks. 4MB per file).
          </span>
          <div v-if="selectedFiles.length > 0" style="margin-top: 0.5rem; font-size: 0.8rem; color: var(--accent-gold);">
            {{ selectedFiles.length }} file terpilih untuk diunggah.
          </div>
        </div>

        <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1rem;">
          <button type="button" @click="activeTab = 'list'; resetForm()" class="btn btn-secondary">
            Batal
          </button>
          <button type="submit" class="btn btn-primary" :disabled="auctionStore.loading">
            {{ activeTab === 'create' ? 'Daftarkan Lelang' : 'Simpan Perubahan' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<style scoped>
.dashboard-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-size: 0.9rem;
}

.dashboard-table th, .dashboard-table td {
  padding: 1rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.dashboard-table th {
  font-family: var(--font-heading);
  font-weight: 700;
  text-transform: uppercase;
  font-size: 0.75rem;
  letter-spacing: 0.05em;
  color: var(--text-muted);
}

.table-title-link:hover {
  color: var(--accent-gold) !important;
  text-decoration: underline;
}
</style>