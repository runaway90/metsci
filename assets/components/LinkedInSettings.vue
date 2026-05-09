<template>
  <div class="divide-y divide-slate-100">
    <div class="p-6 space-y-5">

      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-sm font-semibold text-slate-800">LinkedIn Company Page</h3>
          <p class="text-xs text-slate-400 mt-0.5">Publish posts to a LinkedIn organization page.</p>
        </div>
        <button @click="enabled = !enabled"
                class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200"
                :class="enabled ? 'bg-indigo-500' : 'bg-slate-200'">
          <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200"
                :class="enabled ? 'translate-x-4' : 'translate-x-0'"/>
        </button>
      </div>

      <div :class="enabled ? 'opacity-100' : 'opacity-40 pointer-events-none'" class="transition-opacity space-y-4">

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1.5">Organization ID</label>
            <input v-model="organizationId" type="text" placeholder="12345678"
                   class="form-input w-full text-sm font-mono"/>
            <p class="text-[11px] text-slate-400 mt-1">From your LinkedIn company page URL: <code class="bg-slate-100 px-1 rounded">linkedin.com/company/<strong>id</strong>/admin</code>.</p>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1.5">
              Access Token
              <a href="https://www.linkedin.com/developers/apps" target="_blank"
                 class="font-normal text-indigo-500 hover:underline ml-1">LinkedIn Apps ↗</a>
            </label>
            <div class="relative">
              <input v-model="accessToken"
                     :type="showToken ? 'text' : 'password'"
                     :placeholder="hasExistingToken ? '••••••••••••  (saved — leave blank to keep)' : 'AQxxxxxxx…'"
                     class="form-input w-full text-sm pr-10 font-mono"/>
              <button @click="showToken = !showToken" type="button"
                      class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                <svg v-if="!showToken" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178z"/>
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                </svg>
              </button>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">OAuth 2.0 token with scope <code class="bg-slate-100 px-1 rounded">w_organization_social</code>. Valid for 60 days.</p>
          </div>
        </div>

        <!-- How to get token -->
        <div class="flex items-start gap-2 px-3 py-2.5 bg-blue-50 border border-blue-100 rounded-lg">
          <svg class="w-3.5 h-3.5 text-blue-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
          </svg>
          <p class="text-[11px] text-blue-600">
            Create a LinkedIn App → add <strong>Share on LinkedIn</strong> product → request
            <strong>w_organization_social</strong> scope → use OAuth 2.0 3-legged flow to generate a token
            for a user who is an admin of your company page.
          </p>
        </div>

        <!-- Post on events -->
        <div>
          <label class="block text-xs font-semibold text-slate-500 mb-2">Post when</label>
          <div class="space-y-2">
            <label class="flex items-center gap-3 cursor-pointer">
              <input type="checkbox" v-model="postOnCheckpoint" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"/>
              <span class="text-sm text-slate-700">New checkpoint created</span>
            </label>
            <label class="flex items-center gap-3 cursor-pointer">
              <input type="checkbox" v-model="postOnAnalysis" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"/>
              <span class="text-sm text-slate-700">AI analysis completed</span>
            </label>
          </div>
        </div>

        <!-- Test -->
        <div class="space-y-2">
          <p class="text-xs font-semibold text-slate-500">Test post</p>
          <button @click="test" :disabled="testing"
                  class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors disabled:opacity-50 text-slate-700">
            <svg v-if="testing" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            {{ testing ? 'Posting…' : 'Post test update to LinkedIn' }}
          </button>
          <div v-if="testStatus" class="flex items-center gap-1.5 text-xs"
               :class="testStatus.ok ? 'text-emerald-600' : 'text-red-500'">
            <svg v-if="testStatus.ok" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <svg v-else class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
            </svg>
            {{ testStatus.message }}
          </div>
        </div>
      </div>
    </div>

    <!-- Save bar -->
    <div class="flex items-center gap-3 px-6 py-4">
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
  enabled:          { type: Boolean, default: false },
  organizationId:   { type: String,  default: '' },
  postOnCheckpoint: { type: Boolean, default: true },
  postOnAnalysis:   { type: Boolean, default: true },
  hasExistingToken: { type: Boolean, default: false },
  saveUrl:          String,
  testUrl:          String,
})

const enabled          = ref(props.enabled)
const organizationId   = ref(props.organizationId ?? '')
const accessToken      = ref('')
const showToken        = ref(false)
const hasExistingToken = ref(props.hasExistingToken)
const postOnCheckpoint = ref(props.postOnCheckpoint)
const postOnAnalysis   = ref(props.postOnAnalysis)
const testing          = ref(false)
const testStatus       = ref(null)
const saving           = ref(false)
const saved            = ref(false)
const saveError        = ref('')

async function test() {
  testing.value = true; testStatus.value = null
  try {
    const res = await fetch(props.testUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ organizationId: organizationId.value, accessToken: accessToken.value }),
    })
    testStatus.value = await res.json()
  } catch {
    testStatus.value = { ok: false, message: 'Network error' }
  } finally {
    testing.value = false
  }
}

async function save() {
  saving.value = true; saved.value = false; saveError.value = ''
  try {
    const res = await fetch(props.saveUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({
        enabled:          enabled.value,
        organizationId:   organizationId.value,
        accessToken:      accessToken.value,
        postOnCheckpoint: postOnCheckpoint.value,
        postOnAnalysis:   postOnAnalysis.value,
      }),
    })
    if (!res.ok) throw new Error(`HTTP ${res.status}`)
    if (accessToken.value) hasExistingToken.value = true
    saved.value = true
    setTimeout(() => { saved.value = false }, 3000)
  } catch (e) {
    saveError.value = e.message
  } finally {
    saving.value = false
  }
}
</script>
