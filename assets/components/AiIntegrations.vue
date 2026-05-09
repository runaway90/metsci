<template>
  <div>
    <!-- Provider grid -->
    <div class="grid grid-cols-2 gap-5">
      <div v-for="p in PROVIDERS" :key="p.id" class="card overflow-hidden">
        <!-- Card header -->
        <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-3">
          <div :class="p.color" class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0">
            <span class="text-white text-sm font-bold">{{ p.abbr }}</span>
          </div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2">
              <h3 class="text-sm font-semibold text-slate-800">{{ p.name }}</h3>
              <!-- Active badge -->
              <span v-if="integrated(p.id)?.isActive"
                    class="text-[10px] px-1.5 py-0.5 bg-indigo-100 text-indigo-600 rounded font-semibold">
                Active
              </span>
            </div>
            <p class="text-xs text-slate-400">{{ p.tagline }}</p>
          </div>
          <!-- Status dot -->
          <div v-if="integrated(p.id)" class="shrink-0">
            <span v-if="integrated(p.id).lastStatus === 'ok'"
                  class="flex items-center gap-1 text-xs text-emerald-600">
              <span class="w-2 h-2 rounded-full bg-emerald-400"></span> OK
            </span>
            <span v-else-if="integrated(p.id).lastStatus === 'error'"
                  class="flex items-center gap-1 text-xs text-red-500">
              <span class="w-2 h-2 rounded-full bg-red-400"></span> Error
            </span>
            <span v-else class="flex items-center gap-1 text-xs text-slate-400">
              <span class="w-2 h-2 rounded-full bg-slate-300"></span> Saved
            </span>
          </div>
        </div>

        <!-- Connected state -->
        <div v-if="integrated(p.id) && editingId !== p.id" class="px-5 py-4 space-y-3">
          <div class="flex items-center gap-2 text-xs text-slate-500">
            <svg class="w-3.5 h-3.5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/>
            </svg>
            <code class="font-mono text-slate-600">{{ integrated(p.id).maskedKey }}</code>
          </div>
          <div class="flex items-center gap-2 text-xs text-slate-500">
            <svg class="w-3.5 h-3.5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5"/>
            </svg>
            <span class="font-medium text-slate-700">{{ integrated(p.id).selectedModel }}</span>
          </div>
          <p v-if="integrated(p.id).lastStatusMessage" class="text-xs"
             :class="integrated(p.id).lastStatus === 'error' ? 'text-red-500' : 'text-emerald-600'">
            {{ integrated(p.id).lastStatusMessage }}
            <span v-if="integrated(p.id).lastTestedAt" class="text-slate-400 ml-1">
              · {{ integrated(p.id).lastTestedAt }}
            </span>
          </p>

          <div class="flex items-center gap-2 pt-1 flex-wrap">
            <!-- Test -->
            <button @click="test(p.id)" :disabled="testing === p.id"
                    class="px-3 py-1.5 text-xs bg-slate-100 text-slate-600 rounded-md hover:bg-slate-200 transition-colors disabled:opacity-50 flex items-center gap-1.5">
              <svg v-if="testing !== p.id" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z"/>
              </svg>
              <svg v-else class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
              </svg>
              {{ testing === p.id ? 'Testing…' : 'Test' }}
            </button>

            <!-- Set active / deactivate -->
            <button v-if="!integrated(p.id).isActive" @click="activate(p.id)"
                    class="px-3 py-1.5 text-xs bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition-colors">
              Set active
            </button>
            <button v-else @click="deactivate(p.id)"
                    class="px-3 py-1.5 text-xs bg-slate-100 text-slate-600 rounded-md hover:bg-slate-200 transition-colors">
              Deactivate
            </button>

            <!-- Edit -->
            <button @click="startEdit(p.id)"
                    class="px-3 py-1.5 text-xs text-slate-400 hover:text-slate-700 transition-colors">
              Edit
            </button>

            <!-- Disconnect -->
            <button @click="disconnect(p.id)"
                    class="px-3 py-1.5 text-xs text-slate-300 hover:text-red-500 transition-colors ml-auto">
              Disconnect
            </button>
          </div>
        </div>

        <!-- Form (add or edit) -->
        <div v-else-if="editingId === p.id || (!integrated(p.id) && addingId === p.id)"
             class="px-5 py-4 space-y-3">
          <div>
            <label class="form-label">API Key</label>
            <input v-model="form.apiKey" type="password"
                   :placeholder="integrated(p.id) ? integrated(p.id).maskedKey : p.keyPlaceholder"
                   class="form-input text-xs font-mono"
                   autocomplete="off">
            <p v-if="integrated(p.id)" class="text-[11px] text-slate-400 mt-1">
              Leave blank to keep the current key.
            </p>
          </div>
          <div>
            <label class="form-label">Model</label>
            <select v-model="form.selectedModel" class="form-input text-xs">
              <option v-for="m in p.models" :key="m.id" :value="m.id">{{ m.label }}</option>
            </select>
          </div>
          <div class="flex gap-2">
            <button @click="save(p.id)" :disabled="saving === p.id"
                    class="px-3 py-1.5 text-xs bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition-colors disabled:opacity-50">
              {{ saving === p.id ? 'Saving…' : 'Save' }}
            </button>
            <button @click="cancelForm()"
                    class="px-3 py-1.5 text-xs text-slate-500 hover:text-slate-700">Cancel</button>
          </div>
          <p v-if="formError" class="text-xs text-red-500">{{ formError }}</p>
        </div>

        <!-- Empty state -->
        <div v-else class="px-5 py-5 text-center">
          <p class="text-xs text-slate-400 mb-3">Not connected</p>
          <button @click="startAdd(p.id)"
                  class="px-4 py-2 text-xs bg-slate-50 text-slate-600 border border-slate-200 rounded-lg hover:border-indigo-300 hover:text-indigo-600 hover:bg-indigo-50 transition-all">
            Connect
          </button>
        </div>
      </div>
    </div>

    <!-- Info note -->
    <div class="mt-6 flex items-start gap-3 px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-500">
      <svg class="w-4 h-4 shrink-0 text-slate-400 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
      </svg>
      <span>
        The <strong>active</strong> integration is used for AI analysis on checkpoints.
        Currently only <strong>Anthropic</strong> is used for analysis — support for other providers is coming soon.
        API keys are stored in the database.
      </span>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'

const PROVIDERS = [
  {
    id: 'anthropic',
    name: 'Anthropic',
    tagline: 'Claude models',
    abbr: 'An',
    color: 'bg-orange-500',
    keyPlaceholder: 'sk-ant-api03-…',
    models: [
      { id: 'claude-opus-4-7',           label: 'Claude Opus 4.7' },
      { id: 'claude-sonnet-4-6',         label: 'Claude Sonnet 4.6' },
      { id: 'claude-haiku-4-5-20251001', label: 'Claude Haiku 4.5' },
    ],
  },
  {
    id: 'openai',
    name: 'OpenAI',
    tagline: 'GPT & o-series models',
    abbr: 'OA',
    color: 'bg-emerald-600',
    keyPlaceholder: 'sk-…',
    models: [
      { id: 'gpt-4o',       label: 'GPT-4o' },
      { id: 'gpt-4o-mini',  label: 'GPT-4o mini' },
      { id: 'gpt-4-turbo',  label: 'GPT-4 Turbo' },
      { id: 'o1-preview',   label: 'o1 preview' },
    ],
  },
  {
    id: 'google',
    name: 'Google',
    tagline: 'Gemini models',
    abbr: 'Gm',
    color: 'bg-blue-600',
    keyPlaceholder: 'AIza…',
    models: [
      { id: 'gemini-2.0-flash',  label: 'Gemini 2.0 Flash' },
      { id: 'gemini-1.5-pro',    label: 'Gemini 1.5 Pro' },
      { id: 'gemini-1.5-flash',  label: 'Gemini 1.5 Flash' },
    ],
  },
  {
    id: 'github',
    name: 'GitHub Models',
    tagline: 'GPT-4o & Llama via GitHub',
    abbr: 'GH',
    color: 'bg-slate-800',
    keyPlaceholder: 'github_pat_…',
    models: [
      { id: 'gpt-4o',                          label: 'GPT-4o' },
      { id: 'gpt-4o-mini',                     label: 'GPT-4o mini' },
      { id: 'Meta-Llama-3.1-70B-Instruct',     label: 'Llama 3.1 70B' },
      { id: 'Mistral-large',                   label: 'Mistral Large' },
    ],
  },
]

const integrations = ref([])   // loaded from server
const editingId  = ref(null)
const addingId   = ref(null)
const saving     = ref(null)
const testing    = ref(null)
const form       = reactive({ apiKey: '', selectedModel: '' })
const formError  = ref(null)

onMounted(() => load())

async function load() {
  const res = await fetch('/ai-integrations/list', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
  integrations.value = await res.json()
}

function integrated(providerId) {
  return integrations.value.find(i => i.provider === providerId) ?? null
}

function startAdd(providerId) {
  const p = PROVIDERS.find(p => p.id === providerId)
  form.apiKey = ''
  form.selectedModel = p.models[0].id
  addingId.value = providerId
  editingId.value = null
  formError.value = null
}

function startEdit(providerId) {
  const existing = integrated(providerId)
  const p = PROVIDERS.find(p => p.id === providerId)
  form.apiKey = ''
  form.selectedModel = existing?.selectedModel ?? p.models[0].id
  editingId.value = providerId
  addingId.value = null
  formError.value = null
}

function cancelForm() {
  editingId.value = null
  addingId.value = null
  formError.value = null
}

async function save(providerId) {
  saving.value = providerId
  formError.value = null
  try {
    const res = await fetch('/ai-integrations', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ provider: providerId, apiKey: form.apiKey, selectedModel: form.selectedModel }),
    })
    const data = await res.json()
    if (!res.ok) { formError.value = data.error || 'Save failed'; return }
    upsert(data)
    cancelForm()
  } finally {
    saving.value = null
  }
}

async function test(providerId) {
  const existing = integrated(providerId)
  if (!existing) return
  testing.value = providerId
  try {
    const res = await fetch(`/ai-integrations/${existing.id}/test`, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
    const data = await res.json()
    upsert({ ...existing, lastStatus: data.status, lastStatusMessage: data.message, lastTestedAt: 'just now' })
  } finally {
    testing.value = null
  }
}

async function activate(providerId) {
  const existing = integrated(providerId)
  if (!existing) return
  const res = await fetch(`/ai-integrations/${existing.id}/activate`, {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
  })
  if (res.ok) {
    integrations.value.forEach(i => { i.isActive = false })
    upsert({ ...existing, isActive: true })
  }
}

async function deactivate(providerId) {
  const existing = integrated(providerId)
  if (!existing) return
  const res = await fetch(`/ai-integrations/${existing.id}/deactivate`, {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
  })
  if (res.ok) upsert({ ...existing, isActive: false })
}

async function disconnect(providerId) {
  const existing = integrated(providerId)
  if (!existing) return
  if (!confirm(`Disconnect ${providerId}? The API key will be deleted.`)) return
  await fetch(`/ai-integrations/${existing.id}`, {
    method: 'DELETE',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
  })
  integrations.value = integrations.value.filter(i => i.provider !== providerId)
}

function upsert(updated) {
  const idx = integrations.value.findIndex(i => i.provider === updated.provider)
  if (idx >= 0) integrations.value[idx] = updated
  else integrations.value.push(updated)
}
</script>
