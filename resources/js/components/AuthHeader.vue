<template>
  <header class="bg-white shadow">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex justify-between h-16">
        <div class="flex items-center">
          <h1 class="text-xl font-semibold text-gray-900">
            Email Processing System
          </h1>
        </div>
        
        <div class="flex items-center space-x-4">
          <span class="text-gray-700">
            Welcome, {{ user.name }}
          </span>
          
          <form @submit="handleLogout" method="POST" class="inline">
            <button type="submit" 
                    class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-md text-sm font-medium transition-colors">
              Logout
            </button>
          </form>
        </div>
      </div>
    </div>
  </header>
</template>

<script>
export default {
  name: 'AuthHeader',
  computed: {
    user() {
      return window.Laravel?.user || { name: 'User' }
    }
  },
  methods: {
    async handleLogout(event) {
      event.preventDefault()
      
      try {
        const response = await fetch(window.Laravel.logoutUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.Laravel.csrfToken,
            'Accept': 'application/json'
          }
        })
        
        if (response.ok) {
          window.location.href = '/login'
        } else {
          console.error('Logout failed')
        }
      } catch (error) {
        console.error('Logout error:', error)
        // Fallback: redirect to login anyway
        window.location.href = '/login'
      }
    }
  }
}
</script> 