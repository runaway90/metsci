<template>
  <div class="p-5">
    <!-- Confirm dialog -->
    <div v-if="confirmDialog.show"
         class="fixed inset-0 bg-black/40 z-50 flex items-center justify-center"
         @click.self="confirmDialog.show = false">
      <div class="bg-white rounded-xl shadow-xl p-6 w-80">
        <h3 class="font-semibold text-slate-800 mb-1">{{ confirmDialog.title }}</h3>
        <p class="text-sm text-slate-500 mb-5">{{ confirmDialog.message }}</p>
        <div class="flex gap-3">
          <button @click="confirmDialog.onConfirm"
                  class="flex-1 py-2 text-sm bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors font-medium">
            Delete
          </button>
          <button @click="confirmDialog.show = false"
                  class="flex-1 py-2 text-sm bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 transition-colors">
            Cancel
          </button>
        </div>
      </div>
    </div>

    <div v-if="error" class="mb-3 px-3 py-2 bg-red-50 border border-red-200 rounded-md text-xs text-red-600">
      {{ error }}
    </div>

    <!-- Units list -->
    <div v-if="units.length === 0" class="text-center py-6">
      <p class="text-xs text-slate-400">No units defined yet.</p>
    </div>

    <div class="space-y-1 mb-4">
      <div v-for="(unit, i) in units" :key="unit.id"
           class="group flex items-center gap-2 px-2.5 py-2 rounded-md hover:bg-slate-50">
        <code class="flex-1 text-xs font-mono font-semibold text-slate-700">{{ unit.name }}</code>
        <span v-if="unit.isSystem"
              class="text-[10px] px-1.5 py-0.5 bg-indigo-50 text-indigo-400 rounded font-medium shrink-0">
          system
        </span>
        <span v-else-if="unit.description"
              class="text-[10px] text-slate-400 truncate max-w-24 hidden group-hover:block">
          {{ unit.description }}
        </span>
        <button v-if="!unit.isSystem"
                @click="askDelete(unit, i)"
                class="opacity-0 group-hover:opacity-100 transition-opacity text-slate-300 hover:text-red-400 shrink-0">
          <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
          </svg>
        </button>
      </div>
    </div>

    <!-- Add unit form -->
    <div v-if="!showForm" class="border-t border-slate-100 pt-4">
      <button @click="showForm = true"
              class="w-full py-2 text-xs text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg border border-dashed border-slate-200 hover:border-indigo-300 transition-all">
        + Add unit
      </button>
    </div>

    <div v-else class="border-t border-slate-100 pt-4 space-y-2">
      <p class="text-xs font-semibold text-slate-600">New unit</p>
      <input v-model="form.name" type="text" placeholder="e.g. km², ratio, FTE"
             @keydown.enter="save"
             class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-md outline-none focus:border-indigo-400 font-mono">
      <input v-model="form.description" type="text" placeholder="Description (optional)"
             @keydown.enter="save"
             class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-md outline-none focus:border-indigo-400">
      <div class="flex gap-2">
        <button @click="save" :disabled="!form.name.trim() || saving"
                class="px-3 py-1.5 text-xs bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition-colors disabled:opacity-50">
          {{ saving ? '...' : 'Add' }}
        </button>
        <button @click="showForm = false; error = null"
                class="px-3 py-1.5 text-xs text-slate-500 hover:text-slate-700">Cancel</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'

const props = defineProps({ units: Array })

const units = ref(props.units || [])
const showForm = ref(false)
const saving = ref(false)
const error = ref(null)
const form = reactive({ name: '', description: '' })
const confirmDialog = reactive({ show: false, title: '', message: '', onConfirm: null })

function askDelete(unit, i) {
  confirmDialog.title = 'Delete unit'
  confirmDialog.message = `Delete unit "${unit.name}"? Existing metrics using this unit won't be affected.`
  confirmDialog.onConfirm = () => { confirmDialog.show = false; deleteUnit(unit, i) }
  confirmDialog.show = true
}

async function save() {
  const name = form.name.trim()
  if (!name) return
  saving.value = true
  error.value = null
  try {
    const res = await fetch('/units', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ name, description: form.description }),
    })
    const data = await res.json()
    if (!res.ok) {
      error.value = data.error || 'Failed to save'
      return
    }
    units.value.push(data)
    units.value.sort((a, b) => a.name.localeCompare(b.name))
    form.name = ''
    form.description = ''
    showForm.value = false
  } finally {
    saving.value = false
  }
}

async function deleteUnit(unit, i) {
  await fetch(`/units/${unit.id}`, {
    method: 'DELETE',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
  })
  units.value.splice(units.value.findIndex(u => u.id === unit.id), 1)
}
</script>
