<template>
  <div class="divide-y divide-slate-100">

    <!-- Sub-tab bar -->
    <div class="flex border-b border-slate-100 px-6 pt-4 gap-1">
      <button v-for="tab in ['Notifications', 'Integrations']" :key="tab"
              @click="activeTab = tab" type="button"
              class="px-3 py-1.5 text-xs font-semibold rounded-t-lg border-b-2 transition-colors -mb-px"
              :class="activeTab === tab
                ? 'border-indigo-500 text-indigo-600 bg-indigo-50/60'
                : 'border-transparent text-slate-500 hover:text-slate-700'">
        {{ tab }}
      </button>
    </div>

    <!-- ── Notifications tab ─────────────────────────────────────── -->
    <div v-show="activeTab === 'Notifications'" class="p-6 space-y-5">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-sm font-semibold text-slate-800">Email Notifications</h3>
          <p class="text-xs text-slate-400 mt-0.5">Send automated emails when key project events occur.</p>
        </div>
        <button @click="notifyEnabled = !notifyEnabled"
                class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200"
                :class="notifyEnabled ? 'bg-indigo-500' : 'bg-slate-200'">
          <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200"
                :class="notifyEnabled ? 'translate-x-4' : 'translate-x-0'"/>
        </button>
      </div>

      <div :class="notifyEnabled ? 'opacity-100' : 'opacity-40 pointer-events-none'" class="transition-opacity space-y-5">

        <!-- Recipients -->
        <div>
          <label class="block text-xs font-semibold text-slate-500 mb-1.5">Recipients</label>
          <div class="flex flex-wrap gap-1.5 p-2 border border-slate-200 rounded-lg bg-white min-h-[38px] focus-within:border-indigo-400 transition-colors">
            <span v-for="(email, i) in notifyEmails" :key="i"
                  class="flex items-center gap-1 px-2 py-0.5 text-xs bg-indigo-50 text-indigo-700 rounded border border-indigo-100">
              {{ email }}
              <button @click="removeEmail(i)" class="text-indigo-300 hover:text-indigo-600 ml-0.5 leading-none">×</button>
            </span>
            <input v-model="emailInput"
                   @keydown.enter.prevent="addEmail"
                   @keydown.tab.prevent="addEmail"
                   @blur="addEmail"
                   type="email"
                   placeholder="Add email…"
                   class="flex-1 min-w-24 text-xs outline-none text-slate-700 placeholder-slate-300 bg-transparent"/>
          </div>
          <p class="text-[11px] text-slate-400 mt-1">Press Enter or Tab to add. Defaults to project manager's email if empty.</p>
        </div>

        <!-- Events -->
        <div>
          <label class="block text-xs font-semibold text-slate-500 mb-2">Send when</label>
          <div class="space-y-2">
            <label class="flex items-center gap-3 cursor-pointer">
              <input type="checkbox" v-model="notifyOnCheckpoint" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"/>
              <div>
                <span class="text-sm text-slate-700">New checkpoint created</span>
                <p class="text-xs text-slate-400">Email when a checkpoint is added to this project</p>
              </div>
            </label>
            <label class="flex items-center gap-3 cursor-pointer">
              <input type="checkbox" v-model="notifyOnAnalysis" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"/>
              <div>
                <span class="text-sm text-slate-700">AI analysis completed</span>
                <p class="text-xs text-slate-400">Email when AI analysis finishes for a checkpoint</p>
              </div>
            </label>
          </div>
        </div>

        <!-- ── Template editor ── -->
        <div class="rounded-xl border border-slate-200 overflow-hidden">
          <button @click="templateOpen = !templateOpen" type="button"
                  class="w-full flex items-center justify-between px-4 py-3 bg-slate-50 hover:bg-slate-100 transition-colors text-left">
            <div class="flex items-center gap-2">
              <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
              </svg>
              <span class="text-xs font-semibold text-slate-600">Email template</span>
            </div>
            <svg class="w-4 h-4 text-slate-400 transition-transform duration-200"
                 :class="templateOpen ? 'rotate-180' : ''"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
            </svg>
          </button>

          <div v-show="templateOpen" class="p-4">
            <div class="grid grid-cols-2 gap-5">

              <!-- Controls -->
              <div class="space-y-4">

                <div>
                  <label class="block text-xs font-semibold text-slate-500 mb-1.5">Subject prefix</label>
                  <input v-model="notifySubjectPrefix" type="text" placeholder="[MetSci]"
                         class="form-input w-full text-sm"/>
                  <p class="text-[11px] text-slate-400 mt-1">Prepended to the auto-generated subject line.</p>
                </div>

                <div>
                  <label class="block text-xs font-semibold text-slate-500 mb-2">Include in email</label>
                  <div class="space-y-2">
                    <label class="flex items-center gap-2.5 cursor-pointer">
                      <input type="checkbox" v-model="notifyIncludeProjectInfo"
                             class="w-3.5 h-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"/>
                      <span class="text-sm text-slate-700">Project info</span>
                      <span class="text-[11px] text-slate-400">name &amp; description</span>
                    </label>
                    <label class="flex items-center gap-2.5 cursor-pointer">
                      <input type="checkbox" v-model="notifyIncludeManagerInfo"
                             class="w-3.5 h-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"/>
                      <span class="text-sm text-slate-700">Manager contact</span>
                      <span class="text-[11px] text-slate-400">name &amp; email</span>
                    </label>
                  </div>
                </div>

                <div>
                  <label class="block text-xs font-semibold text-slate-500 mb-1.5">Intro message</label>
                  <textarea v-model="notifyCustomMessage" rows="3"
                            placeholder="Add a custom message that appears at the top of every notification email…"
                            class="form-input w-full text-sm resize-none leading-relaxed"/>
                </div>

                <div>
                  <label class="block text-xs font-semibold text-slate-500 mb-1.5">Footer note</label>
                  <textarea v-model="notifyCustomFooter" rows="2"
                            placeholder="Optional closing text, e.g. contact info or legal note…"
                            class="form-input w-full text-sm resize-none leading-relaxed"/>
                </div>

                <div class="flex items-start gap-2 px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                  <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
                  </svg>
                  <p class="text-[11px] text-slate-500">SMTP delivery is configured globally under
                    <a href="/settings/email" class="text-indigo-500 hover:underline">Settings → Email</a>.</p>
                </div>
              </div>

              <!-- Live preview -->
              <div>
                <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-widest mb-2">Live preview</p>
                <div class="rounded-xl border border-slate-200 overflow-hidden shadow-sm select-none">

                  <!-- Fake browser chrome -->
                  <div class="bg-slate-100 px-3 py-1.5 flex items-center gap-1.5 border-b border-slate-200">
                    <div class="w-2 h-2 rounded-full bg-red-400"/>
                    <div class="w-2 h-2 rounded-full bg-yellow-400"/>
                    <div class="w-2 h-2 rounded-full bg-green-400"/>
                    <span class="ml-2 text-[9px] text-slate-400 font-medium">Email preview</span>
                  </div>

                  <!-- From / To line -->
                  <div class="bg-white px-4 py-2 border-b border-slate-100 text-[9px] text-slate-400 space-y-0.5">
                    <div><span class="font-semibold text-slate-500">From:</span> MetSci &lt;noreply@metsci.app&gt;</div>
                    <div><span class="font-semibold text-slate-500">Subject:</span>
                      <span class="text-slate-600 font-medium">{{ subjectPreview }}</span></div>
                  </div>

                  <!-- Email header band -->
                  <div class="bg-indigo-600 px-4 py-3 flex items-center gap-2.5">
                    <div class="w-6 h-6 bg-white/20 rounded-md flex items-center justify-center shrink-0">
                      <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714a2.25 2.25 0 001.5 2.122V21m-4.5-3.75h4.5"/>
                      </svg>
                    </div>
                    <div>
                      <p class="text-white font-bold text-xs leading-none">MetSci</p>
                      <p class="text-indigo-200 text-[9px] mt-0.5">Project notification</p>
                    </div>
                  </div>

                  <!-- Body -->
                  <div class="bg-white px-4 py-4 space-y-3">

                    <!-- Custom intro message -->
                    <p v-if="notifyCustomMessage" class="text-[10px] text-slate-600 leading-relaxed">{{ notifyCustomMessage }}</p>
                    <p v-else class="text-[10px] text-slate-300 italic">No intro message set.</p>

                    <!-- Project info block -->
                    <div v-if="notifyIncludeProjectInfo"
                         class="border border-indigo-100 rounded-lg p-2.5 bg-indigo-50/60 space-y-1">
                      <p class="text-[9px] font-semibold text-indigo-400 uppercase tracking-widest">Project</p>
                      <p class="font-semibold text-slate-800 text-[10px] leading-snug">{{ props.projectName }}</p>
                      <p v-if="props.projectDescription" class="text-[9px] text-slate-500 leading-snug">{{ truncate(props.projectDescription, 80) }}</p>
                    </div>

                    <!-- Simulated notification content -->
                    <div class="space-y-1.5">
                      <p class="text-[9px] font-semibold text-slate-400 uppercase tracking-widest">Notification</p>
                      <div class="space-y-1">
                        <div class="h-1.5 bg-slate-100 rounded w-full"/>
                        <div class="h-1.5 bg-slate-100 rounded w-4/5"/>
                        <div class="h-1.5 bg-slate-100 rounded w-3/4"/>
                        <div class="h-1.5 bg-slate-100 rounded w-5/6"/>
                        <div class="h-1.5 bg-slate-100 rounded w-2/3"/>
                      </div>
                    </div>

                    <!-- Manager contact block -->
                    <div v-if="notifyIncludeManagerInfo"
                         class="flex items-center gap-2.5 py-2.5 px-3 bg-slate-50 rounded-lg border border-slate-100">
                      <div class="w-7 h-7 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600 font-bold text-[10px] shrink-0">
                        {{ managerInitial }}
                      </div>
                      <div class="min-w-0">
                        <p class="font-semibold text-[10px] text-slate-700 truncate">{{ props.managerName }}</p>
                        <p class="text-[9px] text-slate-400 truncate">{{ props.managerEmail }}</p>
                      </div>
                      <span class="ml-auto shrink-0 text-[9px] text-slate-400 bg-slate-200 px-1.5 py-0.5 rounded">Manager</span>
                    </div>

                    <!-- Footer -->
                    <div class="pt-2 border-t border-slate-100 space-y-0.5">
                      <p v-if="notifyCustomFooter" class="text-[9px] text-slate-500 leading-snug">{{ notifyCustomFooter }}</p>
                      <p class="text-[9px] text-slate-300">Sent by MetSci &nbsp;·&nbsp;
                        <span class="underline cursor-default">Unsubscribe</span></p>
                    </div>
                  </div>

                </div>
              </div>

            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- ── Integrations tab ──────────────────────────────────────── -->
    <div v-show="activeTab === 'Integrations'" class="p-6 space-y-5">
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

    <!-- ── Save bar ───────────────────────────────────────────────── -->
    <div class="flex items-center gap-3 px-6 py-4">
      <button @click="save" :disabled="saving"
              class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors disabled:opacity-50 font-medium">
        {{ saving ? 'Saving…' : 'Save settings' }}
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
import { ref, computed } from 'vue'

const props = defineProps({
  projectId:                 Number,
  projectName:               { type: String, default: '' },
  projectDescription:        { type: String, default: '' },
  managerName:               { type: String, default: '' },
  managerEmail:              { type: String, default: '' },
  notifyEnabled:             { type: Boolean, default: false },
  notifyEmails:              { type: Array,   default: () => [] },
  notifyOnCheckpoint:        { type: Boolean, default: true },
  notifyOnAnalysis:          { type: Boolean, default: true },
  notifySubjectPrefix:       { type: String,  default: '[MetSci]' },
  notifyCustomMessage:       { type: String,  default: '' },
  notifyCustomFooter:        { type: String,  default: '' },
  notifyIncludeProjectInfo:  { type: Boolean, default: true },
  notifyIncludeManagerInfo:  { type: Boolean, default: true },
  jiraEnabled:               { type: Boolean, default: false },
  jiraUrl:                   { type: String,  default: '' },
  jiraProjectKey:            { type: String,  default: '' },
  jiraUserEmail:             { type: String,  default: '' },
  hasJiraToken:              { type: Boolean, default: false },
  saveUrl:                   String,
  jiraTestUrl:               String,
})

const activeTab = ref('Notifications')

const notifyEnabled            = ref(props.notifyEnabled)
const notifyEmails             = ref([...props.notifyEmails])
const notifyOnCheckpoint       = ref(props.notifyOnCheckpoint)
const notifyOnAnalysis         = ref(props.notifyOnAnalysis)
const notifySubjectPrefix      = ref(props.notifySubjectPrefix ?? '[MetSci]')
const notifyCustomMessage      = ref(props.notifyCustomMessage ?? '')
const notifyCustomFooter       = ref(props.notifyCustomFooter ?? '')
const notifyIncludeProjectInfo = ref(props.notifyIncludeProjectInfo)
const notifyIncludeManagerInfo = ref(props.notifyIncludeManagerInfo)
const emailInput               = ref('')
const templateOpen             = ref(false)

const jiraEnabled    = ref(props.jiraEnabled)
const jiraUrl        = ref(props.jiraUrl ?? '')
const jiraProjectKey = ref(props.jiraProjectKey ?? '')
const jiraUserEmail  = ref(props.jiraUserEmail ?? '')
const jiraApiToken   = ref('')
const hasExistingToken = ref(props.hasJiraToken)
const showToken      = ref(false)
const jiraTesting    = ref(false)
const jiraStatus     = ref(null)

const saving    = ref(false)
const saved     = ref(false)
const saveError = ref('')

const managerInitial = computed(() => (props.managerName || '?')[0]?.toUpperCase() ?? '?')

const subjectPreview = computed(() => {
  const prefix = notifySubjectPrefix.value?.trim() || '[MetSci]'
  return `${prefix} Checkpoint added — ${props.projectName || 'Your Project'}`
})

function truncate(str, n) {
  return str && str.length > n ? str.slice(0, n) + '…' : str
}

function addEmail() {
  const v = emailInput.value.trim()
  if (v && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) && !notifyEmails.value.includes(v)) {
    notifyEmails.value.push(v)
  }
  emailInput.value = ''
}

function removeEmail(i) {
  notifyEmails.value.splice(i, 1)
}

async function testJira() {
  jiraTesting.value = true
  jiraStatus.value  = null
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

async function save() {
  saving.value    = true
  saved.value     = false
  saveError.value = ''
  try {
    const res = await fetch(props.saveUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({
        notifyEnabled:            notifyEnabled.value,
        notifyEmails:             notifyEmails.value,
        notifyOnCheckpoint:       notifyOnCheckpoint.value,
        notifyOnAnalysis:         notifyOnAnalysis.value,
        notifySubjectPrefix:      notifySubjectPrefix.value,
        notifyCustomMessage:      notifyCustomMessage.value,
        notifyCustomFooter:       notifyCustomFooter.value,
        notifyIncludeProjectInfo: notifyIncludeProjectInfo.value,
        notifyIncludeManagerInfo: notifyIncludeManagerInfo.value,
        jiraEnabled:              jiraEnabled.value,
        jiraUrl:                  jiraUrl.value,
        jiraProjectKey:           jiraProjectKey.value,
        jiraUserEmail:            jiraUserEmail.value,
        jiraApiToken:             jiraApiToken.value,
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
