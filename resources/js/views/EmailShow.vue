<template>
  <div class="bg-white shadow rounded-lg">
    <div class="px-4 py-5 sm:p-6">
      <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-900">Email Details</h2>
        <router-link 
          to="/emails"
          class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm font-medium"
        >
          Back to Emails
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

      <!-- Email Details -->
      <div v-else-if="email" class="space-y-6">        <!-- Email Header -->
        <div class="bg-gray-50 p-4 rounded-lg">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">From</h3>
              <p class="text-sm text-gray-600">{{ email.from_name || 'Unknown' }} &lt;{{ email.from_email || 'No email' }}&gt;</p>
            </div>
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">Received</h3>
              <p class="text-sm text-gray-600">{{ formatDate(email.received_at) }}</p>
            </div>
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">Subject</h3>
              <p class="text-sm text-gray-600">{{ email.subject || 'No subject' }}</p>
            </div>
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">Status</h3>
              <span :class="getStatusClasses(email.status)" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full">
                {{ capitalizeFirst(email.status || 'unknown') }}
              </span>
            </div>
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">Type</h3>
              <span :class="getTypeClasses(email.type)" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full">
                {{ capitalizeFirst(email.type || 'unknown') }}
              </span>
            </div>
            <div v-if="email.forwarded_to">
              <h3 class="text-lg font-medium text-gray-900 mb-2">Forwarded To</h3>
              <p class="text-sm text-gray-600">{{ email.forwarded_to || 'Not forwarded' }}</p>
            </div>
          </div>
        </div>

        <!-- Keywords Found -->
        <div v-if="email.keywords_found && email.keywords_found.length > 0" class="bg-yellow-50 p-4 rounded-lg">
          <h3 class="text-lg font-medium text-gray-900 mb-2">Keywords Found</h3>
          <div class="flex flex-wrap gap-2">
            <span 
              v-for="keyword in email.keywords_found" 
              :key="keyword"
              class="bg-yellow-200 text-yellow-800 px-2 py-1 rounded-full text-xs font-medium"
            >
              {{ keyword }}
            </span>
          </div>
        </div>

        <!-- Email Body -->
        <div class="bg-white border border-gray-200 rounded-lg">
          <div class="px-4 py-3 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Email Content</h3>
          </div>
          <div class="p-4">
            <div class="prose max-w-none">
              <pre class="whitespace-pre-wrap text-sm text-gray-700 font-mono">{{ email.body || 'No content' }}</pre>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="flex space-x-4">
          <button 
            @click="updateStatus('processed')"
            v-if="email.status === 'pending'"
            class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md text-sm font-medium"
          >
            Mark as Processed
          </button>
          <button 
            @click="updateStatus('ignored')"
            v-if="email.status === 'pending'"
            class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm font-medium"
          >
            Mark as Ignored
          </button>
          <button 
            @click="updateStatus('failed')"
            v-if="email.status === 'pending'"
            class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-md text-sm font-medium"
          >
            Mark as Failed
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { emailAPI } from '../services/api'

export default {
  name: 'EmailShow',
  setup() {
    const route = useRoute()
    const router = useRouter()
    const email = ref(null)
    const loading = ref(true)
    const error = ref(null)

    const getStatusClasses = (status) => {
      const classes = {
        pending: 'bg-yellow-100 text-yellow-800',
        processed: 'bg-green-100 text-green-800',
        forwarded: 'bg-blue-100 text-blue-800',
        ignored: 'bg-gray-100 text-gray-800',
        failed: 'bg-red-100 text-red-800'
      }
      return classes[status] || 'bg-gray-100 text-gray-800'
    }

    const getTypeClasses = (type) => {
      const classes = {
        issue: 'bg-red-100 text-red-800',
        sales: 'bg-green-100 text-green-800',
        mixed: 'bg-yellow-100 text-yellow-800',
        internal: 'bg-blue-100 text-blue-800',
        irrelevant: 'bg-gray-100 text-gray-800'
      }
      return classes[type] || 'bg-gray-100 text-gray-800'
    }

    const capitalizeFirst = (str) => {
      if (!str || typeof str !== 'string') return ''
      return str.charAt(0).toUpperCase() + str.slice(1)
    }

    const formatDate = (date) => {
      if (!date) return 'No date'
      try {
        return new Date(date).toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'long',
          day: 'numeric',
          hour: '2-digit',
          minute: '2-digit',
          second: '2-digit'
        })
      } catch (error) {
        console.error('Error formatting date:', date, error)
        return 'Invalid date'
      }
    }

    const fetchEmail = async () => {
      try {
        loading.value = true
        error.value = null
        const response = await emailAPI.getEmail(route.params.id)
        console.log('Email API response:', response)
        
        if (response?.status === 200) {
          // The API returns { data: { ... } } structure
          email.value = response.data.data || response.data
          console.log('Email data set:', email.value)
        } else {
          error.value = 'Failed to load email'
        }
      } catch (err) {
        console.error('Error fetching email:', err)
        error.value = err.response?.data?.message || 'Failed to load email'
      } finally {
        loading.value = false
      }
    }

    const updateStatus = async (status) => {
      try {
        await emailAPI.updateStatus(route.params.id, status)
        await fetchEmail() // Refresh email data
      } catch (err) {
        console.error('Error updating email status:', err)
        error.value = err.response?.data?.message || 'Failed to update email status'
      }
    }

    onMounted(() => {
      fetchEmail()
    })

    return {
      email,
      loading,
      error,
      getStatusClasses,
      getTypeClasses,
      capitalizeFirst,
      formatDate,
      updateStatus
    }
  }
}
</script> 