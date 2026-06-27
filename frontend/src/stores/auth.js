import { defineStore } from 'pinia'
import axios from 'axios'

// Set backend URL
const API_URL = 'http://localhost:8000/api'
axios.defaults.baseURL = API_URL

export const usePropertyAuthStore = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem('auth_token') || null,
    user: JSON.parse(localStorage.getItem('auth_user')) || null,
    loading: false,
    error: null,
  }),
  getters: {
    isAuthenticated: (state) => !!state.token,
  },
  actions: {
    init() {
      if (this.token) {
        axios.defaults.headers.common['Authorization'] = `Bearer ${this.token}`
        this.fetchMe()
      }
    },
    async register(name, email, password, password_confirmation) {
      this.loading = true
      this.error = null
      try {
        const response = await axios.post('/auth/register', {
          name,
          email,
          password,
          password_confirmation,
        })
        const { access_token, user } = response.data
        this.token = access_token
        this.user = user
        localStorage.setItem('auth_token', access_token)
        localStorage.setItem('auth_user', JSON.stringify(user))
        axios.defaults.headers.common['Authorization'] = `Bearer ${access_token}`
        return response.data
      } catch (err) {
        this.error = err.response?.data?.message || 'Registrasi gagal'
        throw err
      } finally {
        this.loading = false
      }
    },
    async login(email, password) {
      this.loading = true
      this.error = null
      try {
        const response = await axios.post('/auth/login', { email, password })
        const { access_token, user } = response.data
        this.token = access_token
        this.user = user
        localStorage.setItem('auth_token', access_token)
        localStorage.setItem('auth_user', JSON.stringify(user))
        axios.defaults.headers.common['Authorization'] = `Bearer ${access_token}`
        return response.data
      } catch (err) {
        this.error = err.response?.data?.message || 'Login gagal'
        throw err
      } finally {
        this.loading = false
      }
    },
    async logout() {
      this.loading = true
      try {
        await axios.post('/auth/logout')
      } catch (err) {
        console.error('Logout error on server:', err)
      } finally {
        this.token = null
        this.user = null
        localStorage.removeItem('auth_token')
        localStorage.removeItem('auth_user')
        delete axios.defaults.headers.common['Authorization']
      }
    },
    async fetchMe() {
      try {
        const response = await axios.get('/auth/me')
        this.user = response.data.user
        localStorage.setItem('auth_user', JSON.stringify(this.user))
      } catch (err) {
        console.error('Failed fetching profile, logging out:', err)
        this.logout()
      }
    },
  },
})
