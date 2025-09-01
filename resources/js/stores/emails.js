import { defineStore } from 'pinia'
import { emailAPI } from '../services/api'

export const useEmailsStore = defineStore('emails', {
  state: () => ({
    emails: [],
    currentEmail: null,
    loading: false,
    error: null,
    stats: {
      total: 0,
      pending: 0,
      processed: 0,
      forwarded: 0,
      failed: 0,
      ignored: 0
    },
    pagination: {
      current_page: 1,
      last_page: 1,
      per_page: 20,
      total: 0,
      from: 0,
      to: 0
    },
    filters: {
      status: '',
      type: '',
      date: '',
      search: ''
    }
  }),

  getters: {
    getEmailById: (state) => (id) => {
      return state.emails.find(email => email.id === id)
    },
    
    filteredEmails: (state) => {
      return state.emails
    }
  },

  actions: {
    async fetchEmails(page = 1, filters = {}) {
      this.loading = true
      this.error = null
      
      try {
        console.log('Fetching emails with params:', { page, ...filters })
        const params = { page, ...filters }
        const response = await emailAPI.getEmails(params)
        console.log('Emails API response:', response)
        
        if (response?.status === 200) {
          // Laravel JSON Resource returns data directly
          this.emails = response?.data?.data || []
          this.pagination = response?.data?.meta || {}
          // Fetch stats separately as it's not included in the emails list response
          await this.fetchStats()
        } else {
          this.error = response?.data?.message || 'Failed to fetch emails'
        }
      } catch (error) {
        console.error('Error fetching emails:', error)
        console.error('Error response:', error.response)
        this.error = error.response?.data?.message || 'Failed to fetch emails'
      } finally {
        this.loading = false
      }
    },

    async fetchStats() {
      try {
        console.log('Fetching email stats...')
        const response = await emailAPI.getStats()
        console.log('Email stats API response:', response)
        
        if (response?.status === 200) {
          // Handle both success wrapper and direct data
          this.stats = response?.data?.data || response?.data || {}
        }
      } catch (error) {
        console.error('Error fetching email stats:', error)
        console.error('Email stats error response:', error.response)
      }
    },

    async getEmail(id) {
      try {
        const response = await emailAPI.getEmail(id)
        if (response?.status === 200) {
          this.currentEmail = response.data
          return response.data
        }
      } catch (error) {
        console.error('Error fetching email:', error)
        throw error
      }
    },

    async updateStatus(id, status) {
      try {
        const response = await emailAPI.updateStatus(id, status)
        if (response?.status === 200) {
          // Update the email in the list if it exists
          const emailIndex = this.emails.findIndex(email => email.id === id)
          if (emailIndex !== -1) {
            this.emails[emailIndex].status = status
          }
          return response.data
        }
      } catch (error) {
        console.error('Error updating email status:', error)
        throw error
      }
    },

    async processEmails() {
      try {
        const response = await emailAPI.processEmails()
        if (response?.status === 200) {
          // Refresh the emails list after processing
          await this.fetchEmails(1, this.filters)
          return response.data
        }
      } catch (error) {
        console.error('Error processing emails:', error)
        throw error
      }
    },

    async deleteEmail(id) {
      try {
        const response = await emailAPI.deleteEmail(id)
        if (response?.status === 200) {
          // Remove the email from the list
          this.emails = this.emails.filter(email => email.id !== id)
          return response.data
        }
      } catch (error) {
        console.error('Error deleting email:', error)
        throw error
      }
    },

    clearError() {
      this.error = null
    }
  }
}) 