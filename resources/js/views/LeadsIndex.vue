<template>
  <div class="bg-white shadow rounded-lg">
    <div class="px-4 py-5 sm:p-6">
      <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-900">Leads</h2>
        <div class="flex space-x-4">
          <!-- Search Box -->
          <div class="relative">
            <input 
              type="text" 
              v-model="searchQuery" 
              @input="handleSearch"
              placeholder="Search leads..."
              class="w-64 pl-10 pr-4 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500"
            >
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
              <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
              </svg>
            </div>
          </div>
        </div>
      </div>

      <!-- Statistics -->
      <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-6">
        <div class="bg-blue-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-blue-600">{{ leadsStore.stats.total }}</div>
          <div class="text-sm text-blue-500">Total Leads</div>
        </div>
        <div class="bg-yellow-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-yellow-600">{{ leadsStore.stats.new }}</div>
          <div class="text-sm text-yellow-500">New</div>
        </div>
        <div class="bg-orange-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-orange-600">{{ leadsStore.stats.contacted }}</div>
          <div class="text-sm text-orange-500">Contacted</div>
        </div>
        <div class="bg-green-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-green-600">{{ leadsStore.stats.qualified }}</div>
          <div class="text-sm text-green-500">Qualified</div>
        </div>
        <div class="bg-purple-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-purple-600">{{ leadsStore.stats.converted }}</div>
          <div class="text-sm text-purple-500">Converted</div>
        </div>
        <div class="bg-gray-50 p-4 rounded-lg">
          <div class="text-2xl font-bold text-gray-600">{{ leadsStore.stats.closed }}</div>
          <div class="text-sm text-gray-500">Closed</div>
        </div>
      </div>

      <!-- Loading State -->
      <div v-if="leadsStore.loading" class="flex justify-center py-8">
        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
      </div>

      <!-- Error State -->
      <div v-else-if="leadsStore.error" class="bg-red-50 border border-red-200 rounded-md p-4 mb-6">
        <div class="flex">
          <div class="ml-3">
            <h3 class="text-sm font-medium text-red-800">Error</h3>
            <div class="mt-2 text-sm text-red-700">{{ leadsStore.error }}</div>
          </div>
        </div>
      </div>

      <!-- Leads Table -->
      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lead ID</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="lead in leadsStore.leads" :key="lead.id">
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                {{ lead.unique_id }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ lead.email }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ lead.name || 'N/A' }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span :class="getStatusClasses(lead.status)" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full">
                  {{ capitalizeFirst(lead.status) }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ formatDate(lead.created_at) }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                <router-link 
                  :to="`/leads/${lead.id}`"
                  class="text-indigo-600 hover:text-indigo-900"
                >
                  View Details
                </router-link>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination -->
        <div v-if="leadsStore.pagination.last_page > 1" class="mt-6 flex items-center justify-between">
          <div class="flex-1 flex justify-between sm:hidden">
            <button 
              @click="changePage(leadsStore.pagination.current_page - 1)"
              :disabled="leadsStore.pagination.current_page === 1"
              class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:bg-gray-100 disabled:text-gray-400"
            >
              Previous
            </button>
            <button 
              @click="changePage(leadsStore.pagination.current_page + 1)"
              :disabled="leadsStore.pagination.current_page === leadsStore.pagination.last_page"
              class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:bg-gray-100 disabled:text-gray-400"
            >
              Next
            </button>
          </div>
          <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
            <div>
              <p class="text-sm text-gray-700">
                Showing 
                <span class="font-medium">{{ leadsStore.pagination.from }}</span>
                to 
                <span class="font-medium">{{ leadsStore.pagination.to }}</span>
                of 
                <span class="font-medium">{{ leadsStore.pagination.total }}</span>
                results
              </p>
            </div>
            <div>
              <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                <button 
                  @click="changePage(leadsStore.pagination.current_page - 1)"
                  :disabled="leadsStore.pagination.current_page === 1"
                  class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:bg-gray-100 disabled:text-gray-400"
                >
                  Previous
                </button>
                <button 
                  @click="changePage(leadsStore.pagination.current_page + 1)"
                  :disabled="leadsStore.pagination.current_page === leadsStore.pagination.last_page"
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
import { useLeadsStore } from '../stores/leads'

export default {
  name: 'LeadsIndex',
  setup() {
    const leadsStore = useLeadsStore()
    const searchQuery = ref('')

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
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      })
    }

    const handleSearch = (() => {
      let timeout
      return () => {
        clearTimeout(timeout)
        timeout = setTimeout(async () => {
          if (searchQuery.value.trim()) {
            await leadsStore.searchLeads(searchQuery.value)
          } else {
            await leadsStore.fetchLeads()
          }
        }, 500)
      }
    })()

    const changePage = async (page) => {
      if (page >= 1 && page <= leadsStore.pagination.last_page) {
        if (searchQuery.value.trim()) {
          await leadsStore.searchLeads(searchQuery.value, page)
        } else {
          await leadsStore.fetchLeads(page)
        }
      }
    }

    onMounted(async () => {
      try {
        await leadsStore.fetchLeads()
        console.log('Leads loaded:', leadsStore.leads.length)
      } catch (error) {
        console.error('Error loading leads:', error)
      }
    })

    return {
      leadsStore,
      searchQuery,
      getStatusClasses,
      capitalizeFirst,
      formatDate,
      handleSearch,
      changePage
    }
  }
}
</script> 