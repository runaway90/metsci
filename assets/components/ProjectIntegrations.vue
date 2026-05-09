<template>
  <div class="divide-y divide-slate-100">

    <div class="p-6 space-y-5">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-sm font-semibold text-slate-800">Jira Integration</h3>
          <p class="text-xs text-slate-400 mt-0.5">Sync checkpoints and issues with a Jira project.</p>
        </div>
        <button @click="jiraEnabled = !jiraEnabled"
                class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200"
                :class="jiraEnabled ? 'bg-indigo-500' : 'bg-slate-200'">
          <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200"
                :class="jiraEnabled ? 'translate-x-4' : 'translate-x-0'"/>
        </button>
      </div>

      <div :class="jiraEnabled ? 'opacity-100' : 'opacity-40 pointer-events-none'" class="transition-opacity space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <div class="col-span-2">
            <label class="block text-xs font-semibold text-slate-500 mb-1.5">Jira URL</label>
            <input v-model="jiraUrl" type="url" placeholder="https://yourcompany.atlassian.net"
                   class="form-input w-full text-sm"/>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1.5">Project key</label>
            <input v-model="jiraProjectKey" type="text" placeholder="PROJ"
                   class="form-input w-full text-sm uppercase"
                   @input="jiraProjectKey = jiraProjectKey.toUpperCase()"/>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1.5">Account email</label>
            <input v-model="jiraUserEmail" type="email" placeholder="you@company.com"
                   class="form-input w-full text-sm"/>
          </div>
          <div class="col-span-2">
            <label class="block text-xs font-semibold text-slate-500 mb-1.5">API token
              <a href="https://id.atlassian.com/manage-profile/security/api-tokens" target="_blank"
                 class="font-normal text-indigo-500 hover:underline ml-1">Generate ↗</a>
            </label>
            <div class="relative">
              <input v-model="jiraApiToken"
                     :type="showToken ? 'text' : 'password'"
                     :placeholder="hasExistingToken ? '••••••••••••  (saved — leave blank to keep)' : 'Paste your API token'"
                     class="form-input w-full text-sm pr-10"/>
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
          </div>
        </div>

        <!-- Test connection -->
        <div class="flex items-center gap-3">
          <button @click="testJira" :disabled="jiraTesting"
                  class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors disabled:opacity-50 text-slate-700">
            <svg v-if="jiraTesting" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <svg v-else class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"/>
            </svg>
            {{ jiraTesting ? 'Testing…' : 'Test connection' }}
          </button>
          <div v-if="jiraStatus" class="flex items-center gap-1.5 text-xs"
               :class="jiraStatus.ok ? 'text-emerald-600' : 'text-red-500'">
            <svg v-if="jiraStatus.ok" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
            </svg>
            {{ jiraStatus.message }}
          </div>
        </div>

        <div class="flex items-start gap-2 px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-lg">
          <svg class="w-4 h-4 text-slate-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
          </svg>
          <p class="text-xs text-slate-500">When enabled, creating a checkpoint will automatically open a Jira issue in the linked project. AI analysis results will be posted as a comment on the linked issue.</p>
        </div>
      </div>
    </div>

    <!-- Microsoft Teams section -->
    <div class="p-6 space-y-5">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-sm font-semibold text-slate-800">Microsoft Teams</h3>
          <p class="text-xs text-slate-400 mt-0.5">Send checkpoint and analysis notifications to a Teams channel.</p>
        </div>
        <button @click="teamsEnabled = !teamsEnabled"
                class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200"
                :class="teamsEnabled ? 'bg-indigo-500' : 'bg-slate-200'">
          <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200"
                :class="teamsEnabled ? 'translate-x-4' : 'translate-x-0'"/>
        </button>
      </div>

      <div :class="teamsEnabled ? 'opacity-100' : 'opacity-40 pointer-events-none'" class="transition-opacity space-y-4">
        <div>
          <label class="block text-xs font-semibold text-slate-500 mb-1.5">
            Incoming Webhook URL
            <a href="https://learn.microsoft.com/en-us/microsoftteams/platform/webhooks-and-connectors/how-to/add-incoming-webhook" target="_blank"
               class="font-normal text-indigo-500 hover:underline ml-1">How to create ↗</a>
          </label>
          <input v-model="teamsWebhookUrl" type="url" placeholder="https://…webhook.office.com/webhookb2/…"
                 class="form-input w-full text-sm"/>
        </div>

        <div class="flex items-center gap-6">
          <label class="flex items-center gap-2 cursor-pointer select-none">
            <input v-model="teamsNotifyOnCheckpoint" type="checkbox"
                   class="w-4 h-4 rounded border-slate-300 text-indigo-600 accent-indigo-600"/>
            <span class="text-xs text-slate-600">Notify on new checkpoint</span>
          </label>
          <label class="flex items-center gap-2 cursor-pointer select-none">
            <input v-model="teamsNotifyOnAnalysis" type="checkbox"
                   class="w-4 h-4 rounded border-slate-300 text-indigo-600 accent-indigo-600"/>
            <span class="text-xs text-slate-600">Notify on AI analysis</span>
          </label>
        </div>

        <!-- Test connection -->
        <div class="flex items-center gap-3">
          <button @click="testTeams" :disabled="teamsTesting"
                  class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors disabled:opacity-50 text-slate-700">
            <svg v-if="teamsTesting" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <svg v-else class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"/>
            </svg>
            {{ teamsTesting ? 'Sending…' : 'Send test message' }}
          </button>
          <div v-if="teamsStatus" class="flex items-center gap-1.5 text-xs"
               :class="teamsStatus.ok ? 'text-emerald-600' : 'text-red-500'">
            <svg v-if="teamsStatus.ok" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
            </svg>
            {{ teamsStatus.message }}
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
  jiraEnabled:             { type: Boolean, default: false },
  jiraUrl:                 { type: String,  default: '' },
  jiraProjectKey:          { type: String,  default: '' },
  jiraUserEmail:           { type: String,  default: '' },
  hasJiraToken:            { type: Boolean, default: false },
  teamsEnabled:            { type: Boolean, default: false },
  teamsWebhookUrl:         { type: String,  default: '' },
  teamsNotifyOnCheckpoint: { type: Boolean, default: true },
  teamsNotifyOnAnalysis:   { type: Boolean, default: true },
  saveUrl:                 String,
  jiraTestUrl:             String,
  teamsTestUrl:            String,
})

const jiraEnabled    = ref(props.jiraEnabled)
const jiraUrl        = ref(props.jiraUrl ?? '')
const jiraProjectKey = ref(props.jiraProjectKey ?? '')
const jiraUserEmail  = ref(props.jiraUserEmail ?? '')
const jiraApiToken   = ref('')
const hasExistingToken = ref(props.hasJiraToken)
const showToken      = ref(false)
const jiraTesting    = ref(false)
const jiraStatus     = ref(null)

const teamsEnabled            = ref(props.teamsEnabled)
const teamsWebhookUrl         = ref(props.teamsWebhookUrl ?? '')
const teamsNotifyOnCheckpoint = ref(props.teamsNotifyOnCheckpoint)
const teamsNotifyOnAnalysis   = ref(props.teamsNotifyOnAnalysis)
const teamsTesting            = ref(false)
const teamsStatus             = ref(null)

const saving    = ref(false)
const saved     = ref(false)
const saveError = ref('')

async function testJira() {
  jiraTesting.value = true; jiraStatus.value = null
  try {
    const res = await fetch(props.jiraTestUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({
        jiraUrl:        jiraUrl.value,
        jiraProjectKey: jiraProjectKey.value,
        jiraUserEmail:  jiraUserEmail.value,
        jiraApiToken:   jiraApiToken.value,
      }),
    })
    jiraStatus.value = await res.json()
  } catch {
    jiraStatus.value = { ok: false, message: 'Network error' }
  } finally {
    jiraTesting.value = false
  }
}

async function testTeams() {
  teamsTesting.value = true; teamsStatus.value = null
  try {
    const res = await fetch(props.teamsTestUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ teamsWebhookUrl: teamsWebhookUrl.value }),
    })
    teamsStatus.value = await res.json()
  } catch {
    teamsStatus.value = { ok: false, message: 'Network error' }
  } finally {
    teamsTesting.value = false
  }
}

async function save() {
  saving.value = true; saved.value = false; saveError.value = ''
  try {
    const res = await fetch(props.saveUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({
        jiraEnabled:             jiraEnabled.value,
        jiraUrl:                 jiraUrl.value,
        jiraProjectKey:          jiraProjectKey.value,
        jiraUserEmail:           jiraUserEmail.value,
        jiraApiToken:            jiraApiToken.value,
        teamsEnabled:            teamsEnabled.value,
        teamsWebhookUrl:         teamsWebhookUrl.value,
        teamsNotifyOnCheckpoint: teamsNotifyOnCheckpoint.value,
        teamsNotifyOnAnalysis:   teamsNotifyOnAnalysis.value,
      }),
    })
    if (!res.ok) throw new Error(`HTTP ${res.status}`)
    if (jiraApiToken.value) hasExistingToken.value = true
    saved.value = true
    setTimeout(() => { saved.value = false }, 3000)
  } catch (e) {
    saveError.value = e.message
  } finally {
    saving.value = false
  }
}
</script>
