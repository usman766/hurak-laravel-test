import { createApp } from 'vue'
import { createRouter, createWebHistory } from 'vue-router'
import { createPinia } from 'pinia'
import App from './App.vue'

// Import components
import EmailsIndex from './views/EmailsIndex.vue'
import EmailShow from './views/EmailShow.vue'
import LeadsIndex from './views/LeadsIndex.vue'
import LeadShow from './views/LeadShow.vue'

// Router configuration
const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', redirect: '/dashboard' },
    { path: '/dashboard', redirect: '/leads' },
    { path: '/leads', name: 'leads.index', component: LeadsIndex },
    { path: '/leads/:id', name: 'leads.show', component: LeadShow },
    { path: '/emails', name: 'emails.index', component: EmailsIndex },
    { path: '/emails/:id', name: 'emails.show', component: EmailShow },
  ]
})

// Create app
const app = createApp(App)
app.use(createPinia())
app.use(router)
app.mount('#app') 