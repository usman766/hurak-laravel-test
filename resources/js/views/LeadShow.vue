<template>
  <div class="bg-white shadow rounded-lg">
    <div class="px-4 py-5 sm:p-6">
      <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-900">Lead Details</h2>
        <router-link 
          to="/leads"
          class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm font-medium"
        >
          Back to Leads
        </router-link>
      </div>

      <!-- Loading State -->
      <div v-if="loading" class="flex justify-center py-8">
        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
      </div>

      <!-- Error State -->
      <div v-else-if="error" class="bg-red-50 border border-red-200 rounded-md p-4 mb-6">
        <div class="flex">
          <div class="ml-3">
            <h3 class="text-sm font-medium text-red-800">Error</h3>
            <div class="mt-2 text-sm text-red-700">{{ error }}</div>
          </div>
        </div>
      </div>

      <!-- Lead Details -->
      <div v-else-if="lead" class="space-y-6">
        <!-- Lead Header -->
        <div class="bg-gray-50 p-4 rounded-lg">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">Lead ID</h3>
              <p class="text-sm text-gray-600">{{ lead.unique_id }}</p>
            </div>
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">Status</h3>
              <span :class="getStatusClasses(lead.status)" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full">
                {{ capitalizeFirst(lead.status) }}
              </span>
            </div>
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">Name</h3>
              <p class="text-sm text-gray-600">{{ lead.name || 'N/A' }}</p>
            </div>
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">Email</h3>
              <p class="text-sm text-gray-600">{{ lead.email }}</p>
            </div>
            <div v-if="lead.phone">
              <h3 class="text-lg font-medium text-gray-900 mb-2">Phone</h3>
              <p class="text-sm text-gray-600">{{ lead.phone }}</p>
            </div>
            <div v-if="lead.company">
              <h3 class="text-lg font-medium text-gray-900 mb-2">Company</h3>
              <p class="text-sm text-gray-600">{{ lead.company }}</p>
            </div>
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">Created</h3>
              <p class="text-sm text-gray-600">{{ formatDate(lead.created_at) }}</p>
            </div>
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">Last Updated</h3>
              <p class="text-sm text-gray-600">{{ formatDate(lead.updated_at) }}</p>
            </div>
          </div>
        </div>

        <!-- Notes -->
        <div v-if="lead.notes" class="bg-blue-50 p-4 rounded-lg">
          <h3 class="text-lg font-medium text-gray-900 mb-2">Notes</h3>
          <p class="text-sm text-gray-700">{{ lead.notes }}</p>
        </div>

        <!-- Status Update -->
        <div class="bg-white border border-gray-200 rounded-lg p-4">
          <h3 class="text-lg font-medium text-gray-900 mb-4">Update Status</h3>
          <div class="flex space-x-4">
            <button 
              @click="updateStatus('new')"
              :class="lead.status === 'new' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700'"
              class="px-4 py-2 rounded-md text-sm font-medium hover:bg-blue-600 hover:text-white"
            >
              New
            </button>
            <button 
              @click="updateStatus('contacted')"
              :class="lead.status === 'contacted' ? 'bg-yellow-600 text-white' : 'bg-gray-200 text-gray-700'"
              class="px-4 py-2 rounded-md text-sm font-medium hover:bg-yellow-600 hover:text-white"
            >
              Contacted
            </button>
            <button 
              @click="updateStatus('qualified')"
              :class="lead.status === 'qualified' ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700'"
              class="px-4 py-2 rounded-md text-sm font-medium hover:bg-green-600 hover:text-white"
            >
              Qualified
            </button>
            <button 
              @click="updateStatus('converted')"
              :class="lead.status === 'converted' ? 'bg-purple-600 text-white' : 'bg-gray-200 text-gray-700'"
              class="px-4 py-2 rounded-md text-sm font-medium hover:bg-purple-600 hover:text-white"
            >
              Converted
            </button>
            <button 
              @click="updateStatus('closed')"
              :class="lead.status === 'closed' ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700'"
              class="px-4 py-2 rounded-md text-sm font-medium hover:bg-red-600 hover:text-white"
            >
              Closed
            </button>
          </div>
        </div>

        <!-- Add Note -->
        <div class="bg-white border border-gray-200 rounded-lg p-4">
          <h3 class="text-lg font-medium text-gray-900 mb-4">Add Note</h3>
          <div class="space-y-4">
            <textarea 
              v-model="newNote"
              rows="3"
              placeholder="Enter your note here..."
              class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
            ></textarea>
            <button 
              @click="addNote"
              :disabled="!newNote.trim()"
              class="bg-indigo-600 hover:bg-indigo-700 disabled:bg-gray-400 text-white px-4 py-2 rounded-md text-sm font-medium"
            >
              Add Note
            </button>
          </div>
        </div>

        <!-- Timeline -->
        <div class="bg-white border border-gray-200 rounded-lg">
          <div class="px-4 py-3 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Timeline</h3>
          </div>
          <div class="p-4">
            <div v-if="lead.timeline && Array.isArray(lead.timeline) && lead.timeline.length > 0" class="space-y-4">
              <div 
                v-for="entry in lead.timeline" 
                :key="entry.id"
                class="flex space-x-3"
              >
                <div class="flex-shrink-0">
                  <div class="w-2 h-2 bg-gray-400 rounded-full mt-2"></div>
                </div>
                <div class="flex-1 min-w-0">
                  <div class="text-sm text-gray-900">{{ entry.content }}</div>
                  <div class="text-xs text-gray-500 mt-1">{{ formatDate(entry.timestamp) }}</div>
                </div>
              </div>
            </div>
            <div v-else class="text-gray-500 text-center py-4">
              No timeline entries yet.
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { leadAPI } from '../services/api'

export default {
  name: 'LeadShow',
  setup() {
    const route = useRoute()
    const router = useRouter()
    const lead = ref(null)
    const loading = ref(true)
    const error = ref(null)
    const newNote = ref('')

    const getStatusClasses = (status) => {
      const classes = {
        new: 'bg-blue-100 text-blue-800',
        contacted: 'bg-yellow-100 text-yellow-800',
        qualified: 'bg-green-100 text-green-800',
        converted: 'bg-purple-100 text-purple-800',
        closed: 'bg-red-100 text-red-800'
      }
      return classes[status] || 'bg-gray-100 text-gray-800'
    }

    const capitalizeFirst = (str) => {
      if (!str || typeof str !== 'string') return ''
      return str.charAt(0).toUpperCase() + str.slice(1)
    }

    const formatDate = (date) => {
      return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
      })
    }

    const fetchLead = async () => {
      try {
        loading.value = true
        error.value = null
        const response = await leadAPI.getLead(route.params.id)
        console.log('Lead API response:', response)
        
        if (response?.status === 200) {
          // The API returns { data: { ... } } structure
          lead.value = response.data.data || response.data
          console.log('Lead data set:', lead.value)
        } else {
          error.value = 'Failed to load lead'
        }
      } catch (err) {
        console.error('Error fetching lead:', err)
        error.value = err.response?.data?.message || 'Failed to load lead'
      } finally {
        loading.value = false
      }
    }

    const updateStatus = async (status) => {
      try {
        await leadAPI.updateStatus(route.params.id, status)
        await fetchLead() // Refresh lead data
      } catch (err) {
        console.error('Error updating lead status:', err)
        error.value = err.response?.data?.message || 'Failed to update lead status'
      }
    }

    const addNote = async () => {
      if (!newNote.value.trim()) return
      
      try {
        await leadAPI.addNote(route.params.id, newNote.value)
        newNote.value = '' // Clear the input
        await fetchLead() // Refresh lead data to show new note
      } catch (err) {
        console.error('Error adding note:', err)
        error.value = err.response?.data?.message || 'Failed to add note'
      }
    }

    onMounted(() => {
      fetchLead()
    })

    return {
      lead,
      loading,
      error,
      newNote,
      getStatusClasses,
      capitalizeFirst,
      formatDate,
      updateStatus,
      addNote
    }
  }
}
</script> 