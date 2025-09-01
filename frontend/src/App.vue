<template>
  <main class="container">
    <h1>Espace Client</h1>

    <section v-if="!me">
      <div v-if="mode==='register'">
        <h2>Créer un compte</h2>
        <form @submit.prevent="register">
          <input v-model="regEmail" type="email" placeholder="Email" required />
          <input v-model="regPassword" type="password" placeholder="Mot de passe" required />
          <ul class="policy">
            <li :class="{ok: regPassword.length >= 8}">8+ caractères</li>
            <li :class="{ok: /[A-Z]/.test(regPassword)}">1 majuscule</li>
            <li :class="{ok: /[^A-Za-z0-9]/.test(regPassword)}">1 caractère spécial</li>
            <li :class="{ok: /\d/.test(regPassword)}">1 chiffre</li>
          </ul>
          <button type="submit" :disabled="isRegistering">{{ isRegistering ? 'Création…' : 'Créer le compte' }}</button>
        </form>
        <p v-if="regMsg" class="info">{{ regMsg }}</p>
        <p class="switch">Déjà un compte ? <a href="#" @click.prevent="mode='login'">Se connecter</a></p>
      </div>

      <div v-else>
        <h2>Se connecter</h2>
        <form @submit.prevent="login">
          <input v-model="email" type="email" placeholder="Email" required />
          <input v-model="password" type="password" placeholder="Mot de passe" required />
          <button type="submit">Connexion</button>
        </form>
        <p v-if="loginError" class="error">{{ loginError }}</p>
        <details class="mt">
          <summary>Mot de passe oublié ?</summary>
          <form @submit.prevent="requestReset" class="mt">
            <input v-model="resetEmail" type="email" placeholder="Email" required />
            <button type="submit">Envoyer le lien</button>
          </form>
          <form @submit.prevent="doReset" class="mt">
            <input v-model="resetToken" placeholder="Token reçu" />
            <input v-model="resetPassword" type="password" placeholder="Nouveau mot de passe" />
            <button type="submit">Réinitialiser</button>
          </form>
          <p v-if="resetMsg" class="info">{{ resetMsg }}</p>
        </details>
        <p class="switch">Nouveau ? <a href="#" @click.prevent="mode='register'">Créer un compte</a></p>
      </div>
    </section>

    <section v-else>
      <div class="me">
        Connecté en tant que {{ me.email }}
        <button @click="logout">Se déconnecter</button>
      </div>

      <h2>Contact</h2>
      <form @submit.prevent="sendContact" enctype="multipart/form-data">
        <input v-model="subject" placeholder="Sujet" required />
        <textarea v-model="message" placeholder="Message" required />
        <input type="file" @change="onFile" />
        <p v-if="file" :class="{error: fileTooBig}">
          Fichier: {{ file.name }} ({{ (file.size/1024/1024).toFixed(2) }} Mo)
          <span v-if="fileTooBig"> - Trop grand (max 2 Mo)</span>
        </p>
        <button type="submit" :disabled="fileTooBig || cooldownMs>0">Envoyer</button>
        <p v-if="cooldownMs>0" class="info">Réessayez dans {{ Math.ceil(cooldownMs/1000) }}s</p>
      </form>
      <p v-if="contactMsg" class="info">{{ contactMsg }}</p>
    </section>
  </main>
</template>

<script setup lang="ts">
import axios from 'axios'
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'  

const router = useRouter()
axios.defaults.baseURL = '/api'

axios.defaults.withCredentials = true

const mode = ref<'login'|'register'>('register')

const email = ref('')
const password = ref('')
const loginError = ref('')
const me = ref<{id:number,email:string}|null>(null)

const loading = ref(true)

async function fetchMe() {
  try {
    const { data } = await axios.get('/me')
    me.value = data.user || null
  } catch { me.value = null }
}

async function login() {
  loginError.value = ''
  try {
    await axios.post('/login', { email: email.value, password: password.value })
    await fetchMe()
  } catch (e: any) {
    loginError.value = 'Identifiants invalides'
  }
}

async function logout() {
  try {
    await axios.post('/logout')
  } catch {
  
  } finally {
    me.value = null
  }
}

const regEmail = ref('')
const regPassword = ref('')
const regMsg = ref('')
const isRegistering = ref(false)

async function register() {
  if (isRegistering.value) return
  isRegistering.value = true
  regMsg.value = ''
  try {
    await axios.post('/register', { email: regEmail.value, password: regPassword.value })
    regMsg.value = 'Compte créé. Connectez-vous maintenant.'
    email.value = regEmail.value
    regEmail.value = ''
    regPassword.value = ''
    mode.value = 'login'
  } catch (e: any) {
    regMsg.value = e?.response?.data?.error || 'Erreur lors de la création du compte'
  } finally {
    isRegistering.value = false
  }
}

const resetEmail = ref('')
const resetToken = ref('')
const resetPassword = ref('')
const resetMsg = ref('')

async function requestReset() {
  try {
    const response = await axios.post('/password/request', {
      email: resetEmail.value
    })
    resetMsg.value = 'Si un compte existe, un email a été enregistré dans le système.'
  } catch (e: any) {
    resetMsg.value = e?.response?.data?.error || 'Erreur lors de l’envoi'
  }
}

async function doReset() {
 
  const tokenValue = resetToken.value
  const passwordValue = resetPassword.value

  if (!tokenValue || !passwordValue) return

  resetMsg.value = ''
  
  try {
    const res = await axios.post('/password/reset', { token: tokenValue, password: passwordValue })

    resetMsg.value = res.data.message || 'Mot de passe mis à jour. Connectez-vous.'

    resetToken.value = ''
    resetPassword.value = ''

    setTimeout(() => {
      router.push('/login')
    }, 2000)

  } catch (e: any) {

    resetMsg.value = e?.response?.data?.error || 'Erreur lors de la réinitialisation'
  }
}

const subject = ref('')
const message = ref('')
const file = ref<File|null>(null)
const fileTooBig = ref(false)
const contactMsg = ref('')
const cooldownMs = ref(0)
let cooldownTimer: number | undefined

function onFile(ev: Event) {
  const target = ev.target as HTMLInputElement
  const f = target.files?.[0] || null
  file.value = f || null
  fileTooBig.value = !!f && f.size > 2*1024*1024
}


async function sendContact() {
  if (!me.value) {
    contactMsg.value = "Vous devez être connecté pour envoyer un message."
    return
  }

  const form = new FormData()
  form.append('subject', subject.value)
  form.append('message', message.value)
  if (file.value) form.append('attachment', file.value)

  try {
    await axios.post('/contact', form, { headers: { 'Content-Type': 'multipart/form-data' } })
    contactMsg.value = 'Message envoyé.'
    subject.value = ''
    message.value = ''
    file.value = null
  } catch (e: any) {
    if (e.response?.status === 401) {
      contactMsg.value = "Vous n'êtes pas connecté."
    } else if (e.response?.status === 429) {
      const retryAfter = e.response.data.retryAfter
      if (retryAfter) {
        const seconds = retryAfter - Math.floor(Date.now() / 1000)
        if (seconds > 0) startCooldown(seconds)
      }
      contactMsg.value = "Vous devez attendre avant de renvoyer un message."
    } else {
      contactMsg.value = e?.response?.data?.error || 'Erreur'
    }
  }
}


function startCooldown(seconds: number) {
  const duration = seconds*1000
  const end = Date.now() + duration
  if (cooldownTimer) window.clearInterval(cooldownTimer)
  cooldownTimer = window.setInterval(() => {
    cooldownMs.value = Math.max(0, end - Date.now())
    if (cooldownMs.value <= 0) {
      window.clearInterval(cooldownTimer)
    }
  }, 250)
}

onMounted(fetchMe)
</script>

<style>
:root { color-scheme: light dark; }
body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Ubuntu, Cantarell, Noto Sans, Helvetica, Arial, "Apple Color Emoji", "Segoe UI Emoji"; margin: 0; }
.container { max-width: 720px; margin: 2rem auto; padding: 0 1rem; }
h2 { margin: .25rem 0 1rem; }
form { display: grid; gap: .5rem; }
input, textarea, button { padding: .5rem .75rem; border-radius: 6px; border: 1px solid #ccc; }
textarea { min-height: 140px; }
button { background: #111827; color: white; border: none; }
.me { margin-bottom: 1rem; display: flex; align-items: center; gap: .5rem; }
.error { color: #b91c1c; }
.info { color: #065f46; }
.policy { list-style: none; padding: 0; display: flex; gap: .5rem; flex-wrap: wrap; }
.policy li { font-size: .85rem; padding: .25rem .5rem; border-radius: 999px; background: #111827; }
.policy li.ok { background: #033c2c; }
.mt { margin-top: 1rem; }
.switch { margin-top: .75rem; font-size: .9rem; }
.switch a { color: #2563eb; }
</style>