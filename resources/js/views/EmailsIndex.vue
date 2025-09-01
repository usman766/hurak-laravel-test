<template>
  <div class="bg-white shadow rounded-lg">
    <div class="px-4 py-5 sm:p-6">
      <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-900">Emails</h2>
        <button 
          @click="processEmails" 
          :disabled="processing"
          class="bg-indigo-600 hover:bg-indigo-700 disabled:bg-gray-400 text-white px-4 py-2 rounded-md text-sm font-medium"
        >
          {{ processing ? 'Processing...' : 'Process Emails' }}
        </button>
      </div>

      <!-- Statistics -->
      <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-6">
        <div class="bg-blue-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-blue-600">{{ emailsStore.stats.total }}</div>
          <div class="text-sm text-blue-500">Total</div>
        </div>
        <div class="bg-yellow-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-yellow-600">{{ emailsStore.stats.pending }}</div>
          <div class="text-sm text-yellow-500">Pending</div>
        </div>
        <div class="bg-green-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-green-600">{{ emailsStore.stats.processed }}</div>
          <div class="text-sm text-green-500">Processed</div>
        </div>
        <div class="bg-purple-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-purple-600">{{ emailsStore.stats.forwarded }}</div>
          <div class="text-sm text-purple-500">Forwarded</div>
        </div>
        <div class="bg-red-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-red-600">{{ emailsStore.stats.failed }}</div>
          <div class="text-sm text-red-500">Failed</div>
        </div>
        <div class="bg-gray-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-gray-600">{{ emailsStore.stats.ignored }}</div>
          <div class="text-sm text-gray-500">Ignored</div>
        </div>
      </div>

      <!-- Filters -->
      <div class="mb-6 bg-gray-50 p-4 rounded-lg">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select v-model="filters.status" @change="applyFilters" class="w-full border-gray-300 rounded-md shadow-sm">
              <option value="">All Statuses</option>
              <option value="pending">Pending</option>
              <option value="processed">Processed</option>
              <option value="forwarded">Forwarded</option>
              <option value="ignored">Ignored</option>
              <option value="failed">Failed</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
            <select v-model="filters.type" @change="applyFilters" class="w-full border-gray-300 rounded-md shadow-sm">
              <option value="">All Types</option>
              <option value="issue">Issue</option>
              <option value="sales">Sales</option>
              <option value="mixed">Mixed</option>
              <option value="internal">Internal</option>
              <option value="irrelevant">Irrelevant</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
            <input 
              type="date" 
              v-model="filters.date" 
              @change="applyFilters"
              class="w-full border-gray-300 rounded-md shadow-sm"
            >
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
            <input 
              type="text" 
              v-model="filters.search" 
              @input="debounceSearch"
              placeholder="Search emails..."
              class="w-full border-gray-300 rounded-md shadow-sm"
            >
          </div>
        </div>
      </div>

      <!-- Loading State -->
      <div v-if="emailsStore.loading" class="flex justify-center py-8">
        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
      </div>

      <!-- Error State -->
      <div v-else-if="emailsStore.error" class="bg-red-50 border border-red-200 rounded-md p-4 mb-6">
        <div class="flex">
          <div class="ml-3">
            <h3 class="text-sm font-medium text-red-800">Error</h3>
            <div class="mt-2 text-sm text-red-700">{{ emailsStore.error }}</div>
          </div>
        </div>
      </div>

      <!-- Emails Table -->
      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">From</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subject</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Received</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="email in emailsStore.emails" :key="email.id">
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm font-medium text-gray-900">{{ email.from_name }}</div>
                <div class="text-sm text-gray-500">{{ email.from_email }}</div>
              </td>
              <td class="px-6 py-4">
                <div class="text-sm text-gray-900">{{ email.subject }}</div>
                <div class="text-sm text-gray-500">{{ email.body_preview }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span :class="getTypeClasses(email.type)" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full">
                  {{ capitalizeFirst(email.type) }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span :class="getStatusClasses(email.status)" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full">
                  {{ capitalizeFirst(email.status) }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ formatDate(email.received_at) }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                <router-link 
                  :to="`/emails/${email.id}`"
                  class="text-indigo-600 hover:text-indigo-900 mr-3"
                >
                  View
                </router-link>
                <button 
                  @click="updateStatus(email.id, 'ignored')"
                  v-if="email.status === 'pending'"
                  class="text-red-600 hover:text-red-900"
                >
                  Ignore
                </button>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination -->
        <div v-if="emailsStore.pagination.last_page > 1" class="mt-6 flex items-center justify-between">
          <div class="flex-1 flex justify-between sm:hidden">
            <button 
              @click="changePage(emailsStore.pagination.current_page - 1)"
              :disabled="emailsStore.pagination.current_page === 1"
              class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:bg-gray-100 disabled:text-gray-400"
            >
              Previous
            </button>
            <button 
              @click="changePage(emailsStore.pagination.current_page + 1)"
              :disabled="emailsStore.pagination.current_page === emailsStore.pagination.last_page"
              class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:bg-gray-100 disabled:text-gray-400"
            >
              Next
            </button>
          </div>
          <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
            <div>
              <p class="text-sm text-gray-700">
                Showing 
                <span class="font-medium">{{ emailsStore.pagination.from }}</span>
                to 
                <span class="font-medium">{{ emailsStore.pagination.to }}</span>
                of 
                <span class="font-medium">{{ emailsStore.pagination.total }}</span>
                results
              </p>
            </div>
            <div>
              <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                <button 
                  @click="changePage(emailsStore.pagination.current_page - 1)"
                  :disabled="emailsStore.pagination.current_page === 1"
                  class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:bg-gray-100 disabled:text-gray-400"
                >
                  Previous
                </button>
                <button 
                  @click="changePage(emailsStore.pagination.current_page + 1)"
                  :disabled="emailsStore.pagination.current_page === emailsStore.pagination.last_page"
                  class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:bg-gray-100 disabled:text-gray-400"
                >
                  Next
                </button>
              </nav>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, onMounted } from 'vue'
import { useEmailsStore } from '../stores/emails'

export default {
  name: 'EmailsIndex',
  setup() {
    const emailsStore = useEmailsStore()
    const processing = ref(false)
    const filters = ref({
      status: '',
      type: '',
      date: '',
      search: ''
    })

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
      return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      })
    }

    const applyFilters = async () => {
      await emailsStore.fetchEmails(1, filters.value)
    }

    const debounceSearch = (() => {
      let timeout
      return () => {
        clearTimeout(timeout)
        timeout = setTimeout(applyFilters, 500)
      }
    })()

    const changePage = async (page) => {
      if (page >= 1 && page <= emailsStore.pagination.last_page) {
        await emailsStore.fetchEmails(page, filters.value)
      }
    }

    const processEmails = async () => {
      processing.value = true
      try {
        await emailsStore.processEmails()
        await emailsStore.fetchEmails(1, filters.value)
      } catch (error) {
        console.error('Error processing emails:', error)
      } finally {
        processing.value = false
      }
    }

    const updateStatus = async (emailId, status) => {
      try {
        await emailsStore.updateStatus(emailId, status)
        await emailsStore.fetchEmails(1, filters.value)
      } catch (error) {
        console.error('Error updating email status:', error)
      }
    }

    onMounted(async () => {
      try {
        await emailsStore.fetchEmails()
        console.log('Emails loaded:', emailsStore.emails.length)
      } catch (error) {
        console.error('Error loading emails:', error)
      }
    })

    return {
      emailsStore,
      processing,
      filters,
      getStatusClasses,
      getTypeClasses,
      capitalizeFirst,
      formatDate,
      applyFilters,
      debounceSearch,
      changePage,
      processEmails,
      updateStatus
    }
  }
}
</script> 