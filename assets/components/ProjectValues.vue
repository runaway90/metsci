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

    <div v-if="localValues.length === 0 && !showValueForm" class="text-center py-6">
      <p class="text-xs text-slate-400">No values defined yet.</p>
    </div>

    <div v-for="(value, vi) in localValues" :key="value.id">
      <div class="group">
        <!-- Value header -->
        <div class="flex items-start justify-between mb-1.5">
          <div>
            <span class="text-sm font-semibold text-slate-700">{{ value.name }}</span>
            <span v-if="value.description" class="text-xs text-slate-400 ml-2">{{ value.description }}</span>
          </div>
          <button @click="askDelete('value', value.name, () => deleteValue(vi))"
                  class="opacity-0 group-hover:opacity-100 transition-opacity p-1 text-slate-300 hover:text-red-400 rounded">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
            </svg>
          </button>
        </div>

        <!-- Metrics list -->
        <div v-if="value.metrics.length > 0" class="space-y-1 mb-2">
          <div v-for="(m, mi) in value.metrics" :key="m.id"
               class="group/metric flex items-center gap-2 text-xs text-slate-500 py-1 px-2 bg-slate-50 rounded-md">
            <span class="w-1.5 h-1.5 rounded-full bg-indigo-300 shrink-0"></span>
            <span :class="m.isActive ? '' : 'line-through text-slate-300'" class="flex-1">{{ m.name }}</span>
            <span v-if="m.unit" class="text-slate-300">{{ m.unit }}</span>
            <button @click="askDelete('metric', m.name, () => deleteMetric(value, mi))"
                    class="opacity-0 group-hover/metric:opacity-100 transition-opacity text-slate-300 hover:text-red-400 ml-1">
              <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>
        </div>
        <div v-else class="text-xs text-slate-300 py-1 px-2 mb-2">No metrics.</div>

        <button @click="openMetricForm(value)"
                class="text-xs text-indigo-500 hover:text-indigo-700 transition-colors mb-1">
          + Add metric
        </button>

        <!-- Add metric form -->
        <div v-if="metricForm.valueId === value.id" class="mt-2 p-3 bg-indigo-50 rounded-lg space-y-2">
          <!-- Metric name with autocomplete -->
          <div class="relative">
            <input v-model="metricForm.name"
                   @focus="metricDropdown = true"
                   @blur="hideDropdown('metric')"
                   type="text" placeholder="Metric name"
                   class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-md outline-none focus:border-indigo-400 bg-white">
            <div v-if="metricDropdown && metricSuggestions.suggested.length + metricSuggestions.others.length > 0"
                 class="absolute top-full left-0 right-0 z-20 bg-white border border-slate-200 rounded-md shadow-lg mt-0.5 max-h-52 overflow-y-auto">
              <template v-if="metricSuggestions.suggested.length > 0">
                <div class="px-2.5 pt-2 pb-1 text-[10px] font-semibold text-indigo-400 uppercase tracking-wide">
                  Suggested for "{{ value.name }}"
                </div>
                <button v-for="s in metricSuggestions.suggested" :key="s.id"
                        @mousedown.prevent="pickMetric(s)"
                        class="w-full text-left px-2.5 py-1.5 text-xs hover:bg-indigo-50 flex items-center gap-2">
                  <span class="font-medium text-slate-700">{{ s.name }}</span>
                  <span v-if="s.unit" class="text-slate-400">{{ s.unit }}</span>
                </button>
              </template>
              <template v-if="metricSuggestions.others.length > 0">
                <div :class="metricSuggestions.suggested.length ? 'border-t border-slate-100' : ''"
                     class="px-2.5 pt-2 pb-1 text-[10px] font-semibold text-slate-400 uppercase tracking-wide">
                  Other metrics
                </div>
                <button v-for="s in metricSuggestions.others" :key="s.id"
                        @mousedown.prevent="pickMetric(s)"
                        class="w-full text-left px-2.5 py-1.5 text-xs hover:bg-slate-50 flex items-center gap-2">
                  <span class="text-slate-600">{{ s.name }}</span>
                  <span v-if="s.unit" class="text-slate-400">{{ s.unit }}</span>
                </button>
              </template>
            </div>
          </div>
          <!-- Unit autocomplete -->
          <UnitInput v-model="metricForm.unit" :units="units" />
          <div class="flex gap-2">
            <button @click="saveMetric(value)" :disabled="!metricForm.name || saving"
                    class="px-3 py-1.5 text-xs bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition-colors disabled:opacity-50">
              {{ saving ? '...' : 'Add' }}
            </button>
            <button @click="metricForm.valueId = null"
                    class="px-3 py-1.5 text-xs text-slate-500 hover:text-slate-700">Cancel</button>
          </div>
        </div>
      </div>

      <div v-if="vi < localValues.length - 1" class="border-b border-slate-100 my-4"></div>
    </div>

    <!-- Add value -->
    <div v-if="!showValueForm" class="mt-4 pt-4" :class="localValues.length ? 'border-t border-slate-100' : ''">
      <button @click="showValueForm = true"
              class="w-full py-2 text-xs text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg border border-dashed border-slate-200 hover:border-indigo-300 transition-all">
        + Add value
      </button>
    </div>

    <div v-if="showValueForm" class="mt-4 pt-4 border-t border-slate-100 space-y-2">
      <p class="text-xs font-semibold text-slate-600">New value</p>
      <!-- Value name with autocomplete -->
      <div class="relative">
        <input v-model="newValue.name"
               @focus="valueDropdown = true"
               @blur="hideDropdown('value')"
               type="text" placeholder="e.g. Scientific contribution"
               class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-md outline-none focus:border-indigo-400">
        <div v-if="valueDropdown && valueSuggestions.length > 0"
             class="absolute top-full left-0 right-0 z-20 bg-white border border-slate-200 rounded-md shadow-lg mt-0.5 max-h-48 overflow-y-auto">
          <div class="px-2.5 pt-2 pb-1 text-[10px] font-semibold text-slate-400 uppercase tracking-wide">
            From catalog
          </div>
          <button v-for="s in valueSuggestions" :key="s.id"
                  @mousedown.prevent="pickValue(s)"
                  class="w-full text-left px-2.5 py-1.5 text-xs hover:bg-indigo-50">
            <span class="font-medium text-slate-700">{{ s.name }}</span>
            <p v-if="s.description" class="text-slate-400 truncate">{{ s.description }}</p>
          </button>
        </div>
      </div>
      <input v-model="newValue.description" type="text" placeholder="Description (optional)"
             class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-md outline-none focus:border-indigo-400">
      <div class="flex gap-2">
        <button @click="saveValue" :disabled="!newValue.name || saving"
                class="px-3 py-1.5 text-xs bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition-colors disabled:opacity-50">
          {{ saving ? 'Saving...' : 'Add value' }}
        </button>
        <button @click="showValueForm = false"
                class="px-3 py-1.5 text-xs text-slate-500 hover:text-slate-700">Cancel</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import UnitInput from './UnitInput.vue'

const props = defineProps({ projectId: Number, values: Array })

const localValues = ref(props.values || [])
const showValueForm = ref(false)
const saving = ref(false)
const newValue = reactive({ name: '', description: '' })
const metricForm = reactive({ valueId: null, currentValue: null, name: '', unit: '' })
const confirmDialog = reactive({ show: false, title: '', message: '', onConfirm: null })
const catalog = reactive({ values: [], metrics: [] })
const units = ref([])
const valueDropdown = ref(false)
const metricDropdown = ref(false)

onMounted(() => {
  fetch('/catalog/data', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(r => r.json())
    .then(data => { catalog.values = data.values; catalog.metrics = data.metrics })
    .catch(() => {})
  fetch('/units', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(r => r.json()).then(d => { units.value = d }).catch(() => {})
})

const valueSuggestions = computed(() => {
  const existing = new Set(localValues.value.map(v => v.name.toLowerCase()))
  const q = newValue.name.toLowerCase()
  return catalog.values.filter(cv =>
    !existing.has(cv.name.toLowerCase()) &&
    (q === '' || cv.name.toLowerCase().includes(q))
  )
})

const metricSuggestions = computed(() => {
  const value = metricForm.currentValue
  if (!value) return { suggested: [], others: [] }
  const existing = new Set(value.metrics.map(m => m.name.toLowerCase()))
  const q = metricForm.name.toLowerCase()
  const filtered = catalog.metrics.filter(cm =>
    !existing.has(cm.name.toLowerCase()) &&
    (q === '' || cm.name.toLowerCase().includes(q))
  )
  const valueName = value.name.toLowerCase()
  return {
    suggested: filtered.filter(cm => cm.suggestedFor?.toLowerCase() === valueName),
    others:    filtered.filter(cm => cm.suggestedFor?.toLowerCase() !== valueName),
  }
})

function hideDropdown(type) {
  setTimeout(() => {
    if (type === 'value') valueDropdown.value = false
    else metricDropdown.value = false
  }, 150)
}

function pickValue(s) {
  newValue.name = s.name
  newValue.description = s.description || ''
  valueDropdown.value = false
}

function pickMetric(s) {
  metricForm.name = s.name
  metricForm.unit = s.unit || ''
  metricDropdown.value = false
}

function askDelete(type, name, onConfirm) {
  confirmDialog.title = `Delete ${type}`
  confirmDialog.message = `Are you sure you want to delete "${name}"? This action cannot be undone.`
  confirmDialog.onConfirm = () => { confirmDialog.show = false; onConfirm() }
  confirmDialog.show = true
}

function openMetricForm(value) {
  metricForm.valueId = value.id
  metricForm.currentValue = value
  metricForm.name = ''
  metricForm.unit = ''
}

async function saveValue() {
  if (!newValue.name) return
  saving.value = true
  try {
    const res = await fetch(`/projects/${props.projectId}/values`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ name: newValue.name, description: newValue.description }),
    })
    const data = await res.json()
    localValues.value.push({ ...data, metrics: [] })
    newValue.name = ''
    newValue.description = ''
    showValueForm.value = false
  } finally {
    saving.value = false
  }
}

async function deleteValue(vi) {
  const value = localValues.value[vi]
  await fetch(`/projects/${props.projectId}/values/${value.id}`, {
    method: 'DELETE',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
  })
  localValues.value.splice(vi, 1)
}

async function saveMetric(value) {
  if (!metricForm.name) return
  saving.value = true
  try {
    const res = await fetch(`/projects/${props.projectId}/values/${value.id}/metrics`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ name: metricForm.name, unit: metricForm.unit }),
    })
    const data = await res.json()
    value.metrics.push({ ...data, isActive: true })
    metricForm.valueId = null
    metricForm.currentValue = null
  } finally {
    saving.value = false
  }
}

async function deleteMetric(value, mi) {
  const metric = value.metrics[mi]
  await fetch(`/projects/${props.projectId}/values/${value.id}/metrics/${metric.id}`, {
    method: 'DELETE',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
  })
  value.metrics.splice(mi, 1)
}
</script>
