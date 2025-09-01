import { defineStore } from 'pinia'
import { leadAPI } from '../services/api'

export const useLeadsStore = defineStore('leads', {
  state: () => ({
    leads: [],
    currentLead: null,
    loading: false,
    error: null,
    stats: {
      total: 0,
      new: 0,
      contacted: 0,
      qualified: 0,
      converted: 0,
      closed: 0,
      today: 0,
      this_week: 0,
      this_month: 0,
      conversion_rate: 0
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
      date: '',
      search: ''
    }
  }),

  getters: {
    getLeadById: (state) => (id) => {
      return state.leads.find(lead => lead.id === id)
    },
    
    filteredLeads: (state) => {
      return state.leads
    }
  },

  actions: {
    async fetchLeads(page = 1, filters = {}) {
      this.loading = true
      this.error = null
      
      try {
        console.log('Fetching leads with params:', { page, ...filters })
        const params = { page, ...filters }
        const response = await leadAPI.getLeads(params)
        console.log('Leads API response:', response)
        
        if (response?.status === 200) {
          // Laravel JSON Resource returns data directly
          this.leads = response?.data?.data || []
          this.pagination = response?.data?.meta || {}
          // Fetch stats separately as it's not included in the leads list response
          await this.fetchStats()
        } else {
          this.error = response?.data?.message || 'Failed to fetch leads'
        }
      } catch (error) {
        console.error('Error fetching leads:', error)
        console.error('Error response:', error.response)
        this.error = error.response?.data?.message || 'Failed to fetch leads'
      } finally {
        this.loading = false
      }
    },

    async fetchStats() {
      try {
        console.log('Fetching stats...')
        const response = await leadAPI.getStats()
        console.log('Stats API response:', response)
        
        if (response?.status === 200) {
          // Handle both success wrapper and direct data
          this.stats = response?.data?.data || response?.data || {}
        }
      } catch (error) {
        console.error('Error fetching stats:', error)
        console.error('Stats error response:', error.response)
      }
    },

    async searchLeads(query, page = 1) {
      try {
        const params = { q: query, page }
        const response = await leadAPI.searchLeads(params)
        
        if (response?.status === 200) {
          this.leads = response?.data?.data || []
          this.pagination = response?.data?.meta || {}
        }
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to search leads'
        console.error('Error searching leads:', error)
      }
    },

    clearError() {
      this.error = null
    }
  }
}) 