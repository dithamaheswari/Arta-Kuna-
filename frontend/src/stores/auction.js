import { defineStore } from 'pinia'
import axios from 'axios'

export const usePropertyAuctionStore = defineStore('auction', {
  state: () => ({
    properties: [],
    currentProperty: null,
    myProperties: [],
    loading: false,
    error: null,
  }),
  actions: {
    async fetchProperties() {
      this.loading = true
      this.error = null
      try {
        const response = await axios.get('/properties')
        this.properties = response.data
      } catch (err) {
        this.error = err.response?.data?.message || 'Gagal memuat properti'
      } finally {
        this.loading = false
      }
    },
    async fetchPropertyDetails(id) {
      this.loading = true
      this.error = null
      try {
        const response = await axios.get(`/properties/${id}`)
        this.currentProperty = response.data.property
        return response.data
      } catch (err) {
        this.error = err.response?.data?.message || 'Gagal memuat detail properti'
        throw err
      } finally {
        this.loading = false
      }
    },
    async fetchMyProperties() {
      this.loading = true
      this.error = null
      try {
        const response = await axios.get('/dashboard/my-properties')
        this.myProperties = response.data
      } catch (err) {
        this.error = err.response?.data?.message || 'Gagal memuat properti saya'
      } finally {
        this.loading = false
      }
    },
    async createProperty(formData) {
      this.loading = true
      this.error = null
      try {
        const response = await axios.post('/properties', formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
          },
        })
        return response.data
      } catch (err) {
        this.error = err.response?.data?.message || 'Gagal menambahkan properti'
        throw err
      } finally {
        this.loading = false
      }
    },
    async updateProperty(id, formData) {
      this.loading = true
      this.error = null
      try {
        // Since Laravel has issues with PUT + multipart/form-data, we can send it with POST and _method=PUT
        const response = await axios.post(`/properties/${id}`, formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
          },
        })
        return response.data
      } catch (err) {
        this.error = err.response?.data?.message || 'Gagal memperbarui properti'
        throw err
      } finally {
        this.loading = false
      }
    },
    async deleteProperty(id) {
      this.loading = true
      this.error = null
      try {
        await axios.delete(`/properties/${id}`)
        this.myProperties = this.myProperties.filter((p) => p.id !== id)
      } catch (err) {
        this.error = err.response?.data?.message || 'Gagal menghapus properti'
        throw err
      } finally {
        this.loading = false
      }
    },
    async placeBid(propertyId, bidAmount) {
      try {
        const response = await axios.post(`/properties/${propertyId}/bid`, {
          bid_amount: bidAmount,
        })
        // Local update if bid succeeded (to ensure responsive feedback)
                if (this.currentProperty && this.currentProperty.id === propertyId) {
          this.currentProperty.current_highest_bid = bidAmount
        }
        return response.data
      } catch (err) {
        throw err
      }
    },
    async buyNow(propertyId) {
      try {
        const response = await axios.post(`/properties/${propertyId}/buy-now`)
        if (this.currentProperty && this.currentProperty.id === propertyId) {
          const buyNowPrice = parseFloat(this.currentProperty.buy_now_price)
          this.currentProperty.current_highest_bid = buyNowPrice
          this.currentProperty.status = 'ended'
          if (response.data.property && response.data.property.winner) {
            this.currentProperty.winner = response.data.property.winner
          }
        }
        return response.data
      } catch (err) {
        throw err
      }
    },
    // Realtime Websocket Event Reducers
    updateHighestBid(propertyId, currentHighestBid, bidsCount, latestBidsList) {
      // Update catalog listing
      const propIndex = this.properties.findIndex((p) => p.id === propertyId)
      if (propIndex !== -1) {
        this.properties[propIndex].current_highest_bid = currentHighestBid
      }
      
      // Update current property if viewing it
      if (this.currentProperty && this.currentProperty.id === propertyId) {
        this.currentProperty.current_highest_bid = currentHighestBid
        
        // Map list from Laravel structure (which might be raw or transformed)
        this.currentProperty.bids = latestBidsList.map(bid => ({
          id: bid.id,
          bid_amount: bid.bid_amount,
          created_at: bid.created_at,
          user: {
            name: bid.bidder_name
          }
        }))
      }
    },
    setAuctionClosed(propertyId, status, winnerName, finalPrice) {
      const propIndex = this.properties.findIndex((p) => p.id === propertyId)
      if (propIndex !== -1) {
        this.properties[propIndex].status = status
        this.properties[propIndex].current_highest_bid = finalPrice
      }

      if (this.currentProperty && this.currentProperty.id === propertyId) {
        this.currentProperty.status = status
        this.currentProperty.current_highest_bid = finalPrice
        if (winnerName) {
          this.currentProperty.winner = { name: winnerName }
        }
      }
    }
  },
})
