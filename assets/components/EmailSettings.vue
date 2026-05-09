<template>
  <div class="p-6 space-y-6">

    <!-- Enable toggle -->
    <div class="flex items-center justify-between">
      <div>
        <h3 class="text-sm font-semibold text-slate-800">Email delivery</h3>
        <p class="text-xs text-slate-400 mt-0.5">Enable to send notification emails from MetSci via SMTP.</p>
      </div>
      <button @click="enabled = !enabled"
              class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200"
              :class="enabled ? 'bg-indigo-500' : 'bg-slate-200'">
        <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200"
              :class="enabled ? 'translate-x-4' : 'translate-x-0'"/>
      </button>
    </div>

    <div :class="enabled ? 'opacity-100' : 'opacity-40 pointer-events-none'" class="transition-opacity space-y-5">

      <!-- SMTP fields -->
      <div class="grid grid-cols-3 gap-4">
        <div class="col-span-2">
          <label class="block text-xs font-semibold text-slate-500 mb-1.5">SMTP Host</label>
          <input v-model="host" type="text" placeholder="smtp.gmail.com" class="form-input w-full text-sm"/>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-500 mb-1.5">Port</label>
          <input v-model.number="port" type="number" placeholder="587" class="form-input w-full text-sm"/>
        </div>
        <div class="col-span-3">
          <label class="block text-xs font-semibold text-slate-500 mb-1.5">Encryption</label>
          <div class="flex gap-2">
            <label v-for="opt in ['tls', 'ssl', 'none']" :key="opt"
                   class="flex items-center gap-2 px-3 py-1.5 border rounded-lg cursor-pointer text-sm transition-colors"
                   :class="encryption === opt ? 'border-indigo-400 bg-indigo-50 text-indigo-700' : 'border-slate-200 text-slate-600 hover:border-slate-300'">
              <input type="radio" v-model="encryption" :value="opt" class="hidden"/>
              <span class="font-mono text-xs uppercase">{{ opt }}</span>
            </label>
          </div>
        </div>
        <div class="col-span-3">
          <label class="block text-xs font-semibold text-slate-500 mb-1.5">Username</label>
          <input v-model="username" type="text" placeholder="your@email.com" class="form-input w-full text-sm"/>
        </div>
        <div class="col-span-3">
          <label class="block text-xs font-semibold text-slate-500 mb-1.5">Password / App password</label>
          <div class="relative">
            <input v-model="password"
                   :type="showPwd ? 'text' : 'password'"
                   :placeholder="hasExistingPwd ? '••••••••  (saved — leave blank to keep)' : 'Enter password'"
                   class="form-input w-full text-sm pr-10"/>
            <button @click="showPwd = !showPwd" type="button"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
              <svg v-if="!showPwd" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
              </svg>
              <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
              </svg>
            </button>
          </div>
        </div>
      </div>

      <div class="border-t border-slate-100"/>

      <!-- From address -->
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold text-slate-500 mb-1.5">From address</label>
          <input v-model="fromEmail" type="email" placeholder="noreply@yourlab.org" class="form-input w-full text-sm"/>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-500 mb-1.5">From name</label>
          <input v-model="fromName" type="text" placeholder="MetSci" class="form-input w-full text-sm"/>
        </div>
      </div>

      <!-- Test connection -->
      <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3">
        <p class="text-xs font-semibold text-slate-600">Test delivery</p>
        <div class="flex gap-2">
          <input v-model="testTo" type="email" placeholder="recipient@example.com"
                 class="form-input flex-1 text-sm"/>
          <button @click="sendTest" :disabled="testing"
                  class="flex items-center gap-1.5 px-4 py-2 text-xs font-medium border border-slate-200 bg-white rounded-lg hover:bg-slate-50 transition-colors disabled:opacity-50 text-slate-700 shrink-0">
            <svg v-if="testing" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <svg v-else class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>
            </svg>
            {{ testing ? 'Testing…' : 'Send test' }}
          </button>
        </div>
        <div v-if="testResult" class="flex items-start gap-2 text-xs"
             :class="testResult.ok ? 'text-emerald-700' : 'text-red-600'">
          <svg v-if="testResult.ok" class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
          </svg>
          <svg v-else class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
          </svg>
          {{ testResult.message }}
        </div>
      </div>
    </div>

    <!-- Save bar -->
    <div class="flex items-center gap-3 pt-2 border-t border-slate-100">
      <button @click="save" :disabled="saving"
              class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors disabled:opacity-50 font-medium">
        {{ saving ? 'Saving…' : 'Save' }}
      </button>
      <span v-if="saved" class="text-sm text-emerald-600 flex items-center gap-1.5">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        Saved
      </span>
      <span v-if="saveError" class="text-sm text-red-500">{{ saveError }}</span>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const props = defineProps({
  enabled:        { type: Boolean, default: false },
  host:           { type: String,  default: '' },
  port:           { type: Number,  default: 587 },
  encryption:     { type: String,  default: 'tls' },
  username:       { type: String,  default: '' },
  hasExistingPwd: { type: Boolean, default: false },
  fromEmail:      { type: String,  default: '' },
  fromName:       { type: String,  default: '' },
  saveUrl:        String,
  testUrl:        String,
})

const enabled    = ref(props.enabled)
const host       = ref(props.host ?? '')
const port       = ref(props.port ?? 587)
const encryption = ref(props.encryption ?? 'tls')
const username   = ref(props.username ?? '')
const password   = ref('')
const fromEmail  = ref(props.fromEmail ?? '')
const fromName   = ref(props.fromName ?? '')
const showPwd    = ref(false)
const hasExistingPwd = ref(props.hasExistingPwd)

const testTo     = ref('')
const testing    = ref(false)
const testResult = ref(null)

const saving     = ref(false)
const saved      = ref(false)
const saveError  = ref('')

async function sendTest() {
  testing.value    = true
  testResult.value = null
  try {
    const res = await fetch(props.testUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ host: host.value, port: port.value, encryption: encryption.value, username: username.value, password: password.value, fromEmail: fromEmail.value, testTo: testTo.value }),
    })
    testResult.value = await res.json()
  } catch {
    testResult.value = { ok: false, message: 'Network error' }
  } finally {
    testing.value = false
  }
}

async function save() {
  saving.value    = true
  saved.value     = false
  saveError.value = ''
  try {
    const res = await fetch(props.saveUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ enabled: enabled.value, host: host.value, port: port.value, encryption: encryption.value, username: username.value, password: password.value, fromEmail: fromEmail.value, fromName: fromName.value }),
    })
    if (!res.ok) throw new Error(`HTTP ${res.status}`)
    if (password.value) hasExistingPwd.value = true
    saved.value = true
    setTimeout(() => { saved.value = false }, 3000)
  } catch (e) {
    saveError.value = e.message
  } finally {
    saving.value = false
  }
}
</script>
