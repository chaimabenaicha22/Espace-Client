// main.ts
import { createApp } from 'vue'
import App from './App.vue'
import axios from 'axios'

// Configuration globale Axios
axios.defaults.baseURL = '/api'
axios.defaults.withCredentials = true

const app = createApp(App)

// Tu peux mettre axios dans l'instance globale si tu veux l'utiliser via `this.$axios` dans les components
app.config.globalProperties.$axios = axios

app.mount('#app')
