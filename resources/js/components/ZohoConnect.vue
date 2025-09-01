<template>
  <div class="relative">
    <a 
      href="/zoho/oauth" 
      class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm flex items-center"
    >
      <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
      </svg>
      Zoho Connect
      <span 
        v-if="connectionStatus" 
        :class="connectionStatus.connected ? 'bg-green-500' : 'bg-red-500'"
        class="ml-2 w-2 h-2 rounded-full"
        :title="connectionStatus.connected ? 'Connected to Zoho Desk' : 'Not connected to Zoho Desk'"
      ></span>
    </a>
  </div>
</template>

<script>
import { ref, onMounted } from 'vue'

export default {
  name: 'ZohoConnect',
  setup() {
    const connectionStatus = ref(null)

    const fetchStatus = async () => {
      try {
        const response = await fetch('/api/zoho/oauth/status')
        if (response.ok) {
          connectionStatus.value = await response.json()
        }
      } catch (error) {
        console.error('Error fetching Zoho status:', error)
      }
    }

    onMounted(() => {
      fetchStatus()
      // Refresh status every 30 seconds
      setInterval(fetchStatus, 30000)
    })

    return {
      connectionStatus
    }
  }
}
</script> 