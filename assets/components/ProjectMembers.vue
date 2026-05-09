<template>
  <div class="p-6">

    <!-- Manager (immutable) -->
    <div class="mb-6">
      <p class="text-xs font-semibold text-slate-400 uppercase tracking-widest mb-3">Manager</p>
      <div class="flex items-center gap-3">
        <div class="w-8 h-8 bg-indigo-600 rounded-full flex items-center justify-center text-white text-xs font-bold shrink-0">
          {{ managerInitials }}
        </div>
        <div class="flex-1 min-w-0">
          <p class="text-sm font-medium text-slate-800 truncate">{{ managerName }}</p>
          <p class="text-xs text-slate-400 truncate">{{ managerEmail }}</p>
        </div>
        <span class="px-2 py-0.5 text-[10px] font-semibold bg-indigo-100 text-indigo-700 rounded">Manager</span>
      </div>
    </div>

    <!-- Active members -->
    <div v-if="localMembers.length > 0" class="mb-6">
      <p class="text-xs font-semibold text-slate-400 uppercase tracking-widest mb-3">Members</p>
      <div class="divide-y divide-slate-50">
        <div v-for="m in localMembers" :key="m.id" class="flex items-center gap-3 py-3">
          <div class="w-8 h-8 bg-slate-100 rounded-full flex items-center justify-center text-slate-600 text-xs font-bold shrink-0">
            {{ m.initials }}
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-slate-800 truncate">{{ m.name }}</p>
            <p class="text-xs text-slate-400 truncate">{{ m.email }}</p>
          </div>
          <select v-if="isManager" v-model="m.role" @change="updateRole(m)"
                  class="text-xs border border-slate-200 rounded-md px-2 py-1.5 outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/10 bg-white">
            <option value="viewer">Viewer</option>
            <option value="editor">Editor</option>
          </select>
          <span v-else class="px-2 py-0.5 text-[10px] font-semibold rounded capitalize"
                :class="m.role === 'editor' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-500'">
            {{ m.role }}
          </span>
          <button v-if="isManager" @click="removeMember(m)" title="Remove"
                  class="text-slate-300 hover:text-red-400 transition-colors ml-1 shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
          </button>
        </div>
      </div>
    </div>
    <div v-else-if="!isManager && !localInvitations.length" class="mb-6 text-sm text-slate-400 text-center py-4">
      No other members yet.
    </div>

    <!-- Pending invitations -->
    <div v-if="localInvitations.length > 0" class="mb-6">
      <p class="text-xs font-semibold text-slate-400 uppercase tracking-widest mb-3">Pending invitations</p>
      <div class="divide-y divide-slate-50">
        <div v-for="inv in localInvitations" :key="inv.id" class="flex items-center gap-3 py-3">
          <div class="w-8 h-8 bg-amber-50 rounded-full flex items-center justify-center shrink-0">
            <svg class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
            </svg>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm text-slate-700 truncate">{{ inv.email }}</p>
            <p class="text-xs text-slate-400">Invite sent · {{ inv.role }}</p>
          </div>
          <span class="px-2 py-0.5 text-[10px] font-semibold bg-amber-100 text-amber-600 rounded">Pending</span>
          <button v-if="isManager" @click="cancelInvitation(inv)" title="Cancel invitation"
                  class="text-slate-300 hover:text-red-400 transition-colors ml-1 shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Invite form (manager only) -->
    <div v-if="isManager" class="pt-5 border-t border-slate-100">
      <p class="text-xs font-semibold text-slate-400 uppercase tracking-widest mb-3">Invite by email</p>
      <div class="flex gap-2">
        <input v-model="newEmail" type="email" placeholder="Email address"
               class="flex-1 px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/10 transition-all"
               @keyup.enter="invite">
        <select v-model="newRole"
                class="px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-indigo-400 bg-white">
          <option value="viewer">Viewer</option>
          <option value="editor">Editor</option>
        </select>
        <button @click="invite" :disabled="adding || !newEmail.trim()"
                class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-50 transition-colors font-medium whitespace-nowrap">
          {{ adding ? '…' : 'Invite' }}
        </button>
      </div>

      <!-- Feedback -->
      <p v-if="error" class="mt-2 text-xs text-red-500">{{ error }}</p>
      <div v-if="successMsg" class="mt-3 flex items-start gap-2 px-3 py-2.5 bg-emerald-50 border border-emerald-200 rounded-lg text-xs text-emerald-700">
        <svg class="w-3.5 h-3.5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
        </svg>
        <span>{{ successMsg }}</span>
      </div>
      <!-- Invite link (when no SMTP) -->
      <div v-if="inviteLink" class="mt-3 p-3 bg-slate-50 border border-slate-200 rounded-lg">
        <p class="text-xs text-slate-500 mb-1.5">SMTP not configured — share this link manually:</p>
        <div class="flex items-center gap-2">
          <input :value="inviteLink" readonly
                 class="flex-1 px-2 py-1.5 text-xs border border-slate-200 rounded bg-white text-slate-600 font-mono outline-none">
          <button @click="copyLink" class="px-2 py-1.5 text-xs bg-slate-200 hover:bg-slate-300 rounded transition-colors font-medium">
            {{ copied ? 'Copied!' : 'Copy' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Legend -->
    <div class="mt-6 pt-4 border-t border-slate-100 flex flex-wrap gap-x-6 gap-y-1 text-xs text-slate-400">
      <span><strong class="text-slate-600">Viewer</strong> — read-only access</span>
      <span><strong class="text-slate-600">Editor</strong> — can add checkpoints and edit metrics</span>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const props = defineProps({
  isManager:    Boolean,
  managerName:  String,
  managerEmail: String,
  members:      Array,
  invitations:  Array,
  addUrl:       String,
  baseUrl:      String,
  cancelBase:   String,
})

const managerInitials  = (props.managerName ?? '?')[0].toUpperCase()
const localMembers     = ref((props.members     ?? []).map(m => ({ ...m })))
const localInvitations = ref((props.invitations ?? []).map(i => ({ ...i })))

const newEmail   = ref('')
const newRole    = ref('viewer')
const adding     = ref(false)
const error      = ref('')
const successMsg = ref('')
const inviteLink = ref('')
const copied     = ref(false)

async function invite() {
  error.value      = ''
  successMsg.value = ''
  inviteLink.value = ''
  const email = newEmail.value.trim()
  if (!email) return
  adding.value = true
  try {
    const res  = await fetch(props.addUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ email, role: newRole.value }),
    })
    const data = await res.json()
    if (!data.ok) { error.value = data.message; return }

    newEmail.value = ''

    if (data.type === 'added') {
      localMembers.value.push(data.member)
      successMsg.value = `${data.member.name} added to the project.`
    } else {
      localInvitations.value.push(data.invitation)
      if (data.emailSent) {
        successMsg.value = `Invitation sent to ${data.invitation.email}.`
      } else {
        successMsg.value = `No account found — share the invite link with ${data.invitation.email}.`
        inviteLink.value = data.link ?? ''
      }
    }
    setTimeout(() => { successMsg.value = '' }, 6000)
  } catch (_) {
    error.value = 'Request failed. Please try again.'
  } finally {
    adding.value = false
  }
}

async function copyLink() {
  try {
    await navigator.clipboard.writeText(inviteLink.value)
    copied.value = true
    setTimeout(() => { copied.value = false }, 2000)
  } catch (_) {}
}

async function updateRole(member) {
  try {
    await fetch(`${props.baseUrl}/${member.userId}`, {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ role: member.role }),
    })
  } catch (_) {}
}

async function removeMember(member) {
  if (!confirm(`Remove ${member.name} from this project?`)) return
  try {
    const res  = await fetch(`${props.baseUrl}/${member.userId}`, {
      method: 'DELETE',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
    const data = await res.json()
    if (data.ok) localMembers.value = localMembers.value.filter(m => m.id !== member.id)
  } catch (_) {}
}

async function cancelInvitation(inv) {
  if (!confirm(`Cancel invitation to ${inv.email}?`)) return
  try {
    const res  = await fetch(`${props.cancelBase}/${inv.id}`, {
      method: 'DELETE',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
    const data = await res.json()
    if (data.ok) localInvitations.value = localInvitations.value.filter(i => i.id !== inv.id)
  } catch (_) {}
}
</script>
