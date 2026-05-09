<template>
  <div class="divide-y divide-slate-100">

    <div class="p-6 space-y-5">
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

        <!-- Template editor -->
        <div class="rounded-xl border border-slate-200 overflow-hidden">
          <button @click="templateOpen = !templateOpen" type="button"
                  class="w-full flex items-center justify-between px-4 py-3 bg-slate-50 hover:bg-slate-100 transition-colors text-left">
            <div class="flex items-center gap-2">
              <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
              </svg>
              <span class="text-xs font-semibold text-slate-600">Email template</span>
            </div>
            <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="templateOpen ? 'rotate-180' : ''"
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
                  <input v-model="notifySubjectPrefix" type="text" placeholder="[MetSci]" class="form-input w-full text-sm"/>
                  <p class="text-[11px] text-slate-400 mt-1">Prepended to the auto-generated subject line.</p>
                </div>

                <div>
                  <label class="block text-xs font-semibold text-slate-500 mb-2">Include in email</label>
                  <div class="space-y-2">
                    <label class="flex items-center gap-2.5 cursor-pointer">
                      <input type="checkbox" v-model="notifyIncludeProjectInfo" class="w-3.5 h-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"/>
                      <span class="text-sm text-slate-700">Project info</span>
                      <span class="text-[11px] text-slate-400">name &amp; description</span>
                    </label>
                    <label class="flex items-center gap-2.5 cursor-pointer">
                      <input type="checkbox" v-model="notifyIncludeManagerInfo" class="w-3.5 h-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"/>
                      <span class="text-sm text-slate-700">Manager contact</span>
                      <span class="text-[11px] text-slate-400">name &amp; email</span>
                    </label>
                  </div>
                </div>

                <div>
                  <label class="block text-xs font-semibold text-slate-500 mb-1.5">Intro message</label>
                  <textarea v-model="notifyCustomMessage" rows="3"
                            placeholder="Custom message at the top of every notification email…"
                            class="form-input w-full text-sm resize-none leading-relaxed"/>
                </div>

                <div>
                  <label class="block text-xs font-semibold text-slate-500 mb-1.5">Footer note</label>
                  <textarea v-model="notifyCustomFooter" rows="2"
                            placeholder="Optional closing text…"
                            class="form-input w-full text-sm resize-none leading-relaxed"/>
                </div>

                <div class="flex items-start gap-2 px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                  <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
                  </svg>
                  <p class="text-[11px] text-slate-500">SMTP delivery is configured globally under
                    <a href="/settings/email" class="text-indigo-500 hover:underline">Settings → Notifications</a>.</p>
                </div>
              </div>

              <!-- Live preview -->
              <div>
                <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-widest mb-2">Live preview</p>
                <div class="rounded-xl border border-slate-200 overflow-hidden shadow-sm select-none">
                  <div class="bg-slate-100 px-3 py-1.5 flex items-center gap-1.5 border-b border-slate-200">
                    <div class="w-2 h-2 rounded-full bg-red-400"/>
                    <div class="w-2 h-2 rounded-full bg-yellow-400"/>
                    <div class="w-2 h-2 rounded-full bg-green-400"/>
                    <span class="ml-2 text-[9px] text-slate-400 font-medium">Email preview</span>
                  </div>
                  <div class="bg-white px-4 py-2 border-b border-slate-100 text-[9px] text-slate-400 space-y-0.5">
                    <div><span class="font-semibold text-slate-500">From:</span> MetSci &lt;noreply@metsci.app&gt;</div>
                    <div><span class="font-semibold text-slate-500">Subject:</span>
                      <span class="text-slate-600 font-medium">{{ subjectPreview }}</span></div>
                  </div>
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
                  <div class="bg-white px-4 py-4 space-y-3">
                    <p v-if="notifyCustomMessage" class="text-[10px] text-slate-600 leading-relaxed">{{ notifyCustomMessage }}</p>
                    <p v-else class="text-[10px] text-slate-300 italic">No intro message set.</p>
                    <div v-if="notifyIncludeProjectInfo" class="border border-indigo-100 rounded-lg p-2.5 bg-indigo-50/60 space-y-1">
                      <p class="text-[9px] font-semibold text-indigo-400 uppercase tracking-widest">Project</p>
                      <p class="font-semibold text-slate-800 text-[10px] leading-snug">{{ props.projectName }}</p>
                      <p v-if="props.projectDescription" class="text-[9px] text-slate-500 leading-snug">{{ truncate(props.projectDescription, 80) }}</p>
                    </div>
                    <div class="space-y-1.5">
                      <p class="text-[9px] font-semibold text-slate-400 uppercase tracking-widest">Notification</p>
                      <div class="space-y-1">
                        <div class="h-1.5 bg-slate-100 rounded w-full"/>
                        <div class="h-1.5 bg-slate-100 rounded w-4/5"/>
                        <div class="h-1.5 bg-slate-100 rounded w-3/4"/>
                        <div class="h-1.5 bg-slate-100 rounded w-5/6"/>
                      </div>
                    </div>
                    <div v-if="notifyIncludeManagerInfo" class="flex items-center gap-2.5 py-2.5 px-3 bg-slate-50 rounded-lg border border-slate-100">
                      <div class="w-7 h-7 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600 font-bold text-[10px] shrink-0">{{ managerInitial }}</div>
                      <div class="min-w-0">
                        <p class="font-semibold text-[10px] text-slate-700 truncate">{{ props.managerName }}</p>
                        <p class="text-[9px] text-slate-400 truncate">{{ props.managerEmail }}</p>
                      </div>
                      <span class="ml-auto shrink-0 text-[9px] text-slate-400 bg-slate-200 px-1.5 py-0.5 rounded">Manager</span>
                    </div>
                    <div class="pt-2 border-t border-slate-100 space-y-0.5">
                      <p v-if="notifyCustomFooter" class="text-[9px] text-slate-500 leading-snug">{{ notifyCustomFooter }}</p>
                      <p class="text-[9px] text-slate-300">Sent by MetSci &nbsp;·&nbsp; <span class="underline cursor-default">Unsubscribe</span></p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- SMS section -->
    <div class="p-6 space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-sm font-semibold text-slate-800">SMS Notifications</h3>
          <p class="text-xs text-slate-400 mt-0.5">Send SMS alerts when key project events occur.</p>
        </div>
        <button @click="smsEnabled = !smsEnabled"
                class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200"
                :class="smsEnabled ? 'bg-indigo-500' : 'bg-slate-200'">
          <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200"
                :class="smsEnabled ? 'translate-x-4' : 'translate-x-0'"/>
        </button>
      </div>

      <div :class="smsEnabled ? 'opacity-100' : 'opacity-40 pointer-events-none'" class="transition-opacity space-y-4">
        <!-- Phone numbers -->
        <div>
          <label class="block text-xs font-semibold text-slate-500 mb-1.5">Phone numbers</label>
          <div class="flex flex-wrap gap-1.5 p-2 border border-slate-200 rounded-lg bg-white min-h-[38px] focus-within:border-indigo-400 transition-colors">
            <span v-for="(phone, i) in smsPhones" :key="i"
                  class="flex items-center gap-1 px-2 py-0.5 text-xs bg-indigo-50 text-indigo-700 rounded border border-indigo-100 font-mono">
              {{ phone }}
              <button @click="removePhone(i)" class="text-indigo-300 hover:text-indigo-600 ml-0.5 leading-none">×</button>
            </span>
            <input v-model="phoneInput"
                   @keydown.enter.prevent="addPhone"
                   @keydown.tab.prevent="addPhone"
                   @blur="addPhone"
                   type="tel"
                   placeholder="+12025551234"
                   class="flex-1 min-w-28 text-xs outline-none text-slate-700 placeholder-slate-300 bg-transparent font-mono"/>
          </div>
          <p class="text-[11px] text-slate-400 mt-1">E.164 format (+12025551234). Press Enter or Tab to add.</p>
        </div>

        <!-- Events -->
        <div class="flex items-center gap-6">
          <label class="flex items-center gap-2 cursor-pointer select-none">
            <input type="checkbox" v-model="smsOnCheckpoint" class="w-4 h-4 rounded border-slate-300 text-indigo-600 accent-indigo-600"/>
            <span class="text-xs text-slate-600">New checkpoint</span>
          </label>
          <label class="flex items-center gap-2 cursor-pointer select-none">
            <input type="checkbox" v-model="smsOnAnalysis" class="w-4 h-4 rounded border-slate-300 text-indigo-600 accent-indigo-600"/>
            <span class="text-xs text-slate-600">AI analysis done</span>
          </label>
        </div>

        <div class="flex items-start gap-2 px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-lg">
          <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
          </svg>
          <p class="text-[11px] text-slate-500">Twilio credentials are configured globally under
            <a href="/settings/notifications#sms" class="text-indigo-500 hover:underline">Settings → Notifications → SMS</a>.</p>
        </div>
      </div>
    </div>

    <!-- Telegram section -->
    <div class="p-6 space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-sm font-semibold text-slate-800">Telegram Notifications</h3>
          <p class="text-xs text-slate-400 mt-0.5">Post alerts to a Telegram chat or channel.</p>
        </div>
        <button @click="telegramEnabled = !telegramEnabled"
                class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200"
                :class="telegramEnabled ? 'bg-indigo-500' : 'bg-slate-200'">
          <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200"
                :class="telegramEnabled ? 'translate-x-4' : 'translate-x-0'"/>
        </button>
      </div>

      <div :class="telegramEnabled ? 'opacity-100' : 'opacity-40 pointer-events-none'" class="transition-opacity space-y-4">
        <div>
          <label class="block text-xs font-semibold text-slate-500 mb-1.5">Chat ID</label>
          <input v-model="telegramChatId" type="text" placeholder="-1001234567890 or @channelname"
                 class="form-input w-full text-sm font-mono"/>
          <p class="text-[11px] text-slate-400 mt-1">Numeric chat ID or public @username. Add <strong>@userinfobot</strong> to your group to find its ID.</p>
        </div>

        <div class="flex items-center gap-6">
          <label class="flex items-center gap-2 cursor-pointer select-none">
            <input type="checkbox" v-model="telegramOnCheckpoint" class="w-4 h-4 rounded border-slate-300 text-indigo-600 accent-indigo-600"/>
            <span class="text-xs text-slate-600">New checkpoint</span>
          </label>
          <label class="flex items-center gap-2 cursor-pointer select-none">
            <input type="checkbox" v-model="telegramOnAnalysis" class="w-4 h-4 rounded border-slate-300 text-indigo-600 accent-indigo-600"/>
            <span class="text-xs text-slate-600">AI analysis done</span>
          </label>
        </div>

        <div class="flex items-start gap-2 px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-lg">
          <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
          </svg>
          <p class="text-[11px] text-slate-500">Bot token is configured globally under
            <a href="/settings/notifications#telegram" class="text-indigo-500 hover:underline">Settings → Notifications → Telegram</a>.</p>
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
import { ref, computed } from 'vue'

const props = defineProps({
  projectName:              { type: String,  default: '' },
  projectDescription:       { type: String,  default: '' },
  managerName:              { type: String,  default: '' },
  managerEmail:             { type: String,  default: '' },
  notifyEnabled:            { type: Boolean, default: false },
  notifyEmails:             { type: Array,   default: () => [] },
  notifyOnCheckpoint:       { type: Boolean, default: true },
  notifyOnAnalysis:         { type: Boolean, default: true },
  notifySubjectPrefix:      { type: String,  default: '[MetSci]' },
  notifyCustomMessage:      { type: String,  default: '' },
  notifyCustomFooter:       { type: String,  default: '' },
  notifyIncludeProjectInfo: { type: Boolean, default: true },
  notifyIncludeManagerInfo: { type: Boolean, default: true },
  smsEnabled:               { type: Boolean, default: false },
  smsPhones:                { type: Array,   default: () => [] },
  smsOnCheckpoint:          { type: Boolean, default: true },
  smsOnAnalysis:            { type: Boolean, default: true },
  telegramEnabled:          { type: Boolean, default: false },
  telegramChatId:           { type: String,  default: '' },
  telegramOnCheckpoint:     { type: Boolean, default: true },
  telegramOnAnalysis:       { type: Boolean, default: true },
  saveUrl:                  String,
})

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
const smsEnabled               = ref(props.smsEnabled)
const smsPhones                = ref([...props.smsPhones])
const smsOnCheckpoint          = ref(props.smsOnCheckpoint)
const smsOnAnalysis            = ref(props.smsOnAnalysis)
const phoneInput               = ref('')
const telegramEnabled          = ref(props.telegramEnabled)
const telegramChatId           = ref(props.telegramChatId ?? '')
const telegramOnCheckpoint     = ref(props.telegramOnCheckpoint)
const telegramOnAnalysis       = ref(props.telegramOnAnalysis)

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
function removeEmail(i) { notifyEmails.value.splice(i, 1) }

function addPhone() {
  const v = phoneInput.value.trim()
  if (v && /^\+\d{7,15}$/.test(v) && !smsPhones.value.includes(v)) {
    smsPhones.value.push(v)
  }
  phoneInput.value = ''
}
function removePhone(i) { smsPhones.value.splice(i, 1) }

async function save() {
  saving.value = true; saved.value = false; saveError.value = ''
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
        smsEnabled:               smsEnabled.value,
        smsPhones:                smsPhones.value,
        smsOnCheckpoint:          smsOnCheckpoint.value,
        smsOnAnalysis:            smsOnAnalysis.value,
        telegramEnabled:          telegramEnabled.value,
        telegramChatId:           telegramChatId.value,
        telegramOnCheckpoint:     telegramOnCheckpoint.value,
        telegramOnAnalysis:       telegramOnAnalysis.value,
      }),
    })
    if (!res.ok) throw new Error(`HTTP ${res.status}`)
    saved.value = true
    setTimeout(() => { saved.value = false }, 3000)
  } catch (e) {
    saveError.value = e.message
  } finally {
    saving.value = false
  }
}
</script>
