import axios from 'axios'

// Create axios instance with base configuration
const api = axios.create({
    baseURL: '/api',
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    },
    withCredentials: true // Include cookies for session authentication
})

// Request interceptor to add CSRF token and auth token
api.interceptors.request.use(config => {
    // Get CSRF token from window.Laravel object or meta tag
    const token = window.Laravel?.csrfToken || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    if (token) {
        config.headers['X-CSRF-TOKEN'] = token
    }
    return config
})

// Response interceptor for error handling
api.interceptors.response.use(
    response => response,
    error => {
        if (error.response?.status === 401) {
            // For 401 errors, just log and reject - don't redirect to prevent loops
            console.error('Authentication error - user may need to refresh the page')
        }
        console.error('API Error:', error.response?.data || error.message)
        return Promise.reject(error)
    }
)

// Email API methods
export const emailAPI = {
    // Get all emails with filters
    getEmails(params = {}) {
        return api.get('/emails', { params })
    },

    // Get single email
    getEmail(id) {
        return api.get(`/emails/${id}`)
    },

    // Get email statistics
    getStats() {
        return api.get('/emails/stats')
    },

    // Process emails
    processEmails() {
        return api.post('/emails/process')
    },

    // Update email status
    updateStatus(id, status) {
        return api.put(`/emails/${id}/status`, { status })
    },

    // Delete email
    deleteEmail(id) {
        return api.delete(`/emails/${id}`)
    }
}

// Lead API methods
export const leadAPI = {
    // Get all leads with filters
    getLeads(params = {}) {
        return api.get('/leads', { params })
    },

    // Get single lead
    getLead(id) {
        return api.get(`/leads/${id}`)
    },

    // Get lead statistics
    getStats() {
        return api.get('/leads/stats')
    },

    // Search leads
    searchLeads(params) {
        // Support both old (string) and new (object) parameter formats
        const searchParams = typeof params === 'string' 
            ? { q: params } 
            : params
        return api.get('/leads/search', { params: searchParams })
    },

    // Update lead
    updateLead(id, data) {
        return api.put(`/leads/${id}`, data)
    },

    // Update lead status
    updateStatus(id, status) {
        return api.post(`/leads/${id}/status`, { status })
    },

    // Add note to lead
    addNote(id, note) {
        return api.post(`/leads/${id}/notes`, { note })
    },

    // Delete lead
    deleteLead(id) {
        return api.delete(`/leads/${id}`)
    }
}

export default api 