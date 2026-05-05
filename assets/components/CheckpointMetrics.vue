<template>
  <div class="p-6">
    <div v-if="projectValues.length === 0" class="text-center py-8 text-sm text-slate-400">
      No values/metrics defined in this project.
    </div>

    <div v-for="pv in projectValues" :key="pv.id" class="mb-8 last:mb-0">
      <div class="flex items-center gap-2 mb-3">
        <span class="inline-block w-2 h-2 rounded-full bg-indigo-400"></span>
        <h4 class="text-xs font-bold text-indigo-600 uppercase tracking-widest">{{ pv.name }}</h4>
      </div>

      <div v-if="pv.metrics.length === 0" class="text-xs text-slate-300 py-2 px-3 bg-slate-50 rounded-lg">
        No active metrics for this value.
      </div>

      <div v-for="metric in pv.metrics" :key="metric.id"
           class="grid grid-cols-[1fr_140px_1fr] gap-3 items-start mb-3 last:mb-0">
        <div class="pt-2">
          <span class="text-sm text-slate-700">{{ metric.name }}</span>
          <span v-if="metric.unit" class="text-xs text-slate-400 ml-1.5">{{ metric.unit }}</span>
        </div>
        <input type="number" step="any"
               :value="getEntry(metric.id).value"
               @input="setEntry(metric.id, 'value', $event.target.value)"
               placeholder="Value"
               class="px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/10 transition-all">
        <input type="text"
               :value="getEntry(metric.id).comment"
               @input="setEntry(metric.id, 'comment', $event.target.value)"
               placeholder="Comment (optional)"
               class="px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/10 transition-all">
      </div>
    </div>

    <div class="flex items-center gap-3 pt-4 border-t border-slate-100 mt-4">
      <button @click="save" :disabled="saving"
              class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-50 transition-colors font-medium">
        {{ saving ? 'Saving...' : 'Save metric values' }}
      </button>
      <transition name="fade">
        <span v-if="saved" class="text-xs text-emerald-600 font-medium flex items-center gap-1">
          <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
          </svg>
          Saved
        </span>
      </transition>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'

const props = defineProps({ checkpointId: Number, projectValues: Array, entries: Array })

const entriesMap = reactive({})
;(props.entries || []).forEach(e => {
  entriesMap[e.metricId] = { value: e.value ?? '', comment: e.comment ?? '' }
})

function getEntry(metricId) {
  if (!entriesMap[metricId]) entriesMap[metricId] = { value: '', comment: '' }
  return entriesMap[metricId]
}
function setEntry(metricId, field, val) {
  if (!entriesMap[metricId]) entriesMap[metricId] = { value: '', comment: '' }
  entriesMap[metricId][field] = val
}

const saving = ref(false)
const saved = ref(false)

async function save() {
  saving.value = true
  saved.value = false
  try {
    await fetch(`/checkpoints/${props.checkpointId}/entries`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ entries: entriesMap }),
    })
    saved.value = true
    setTimeout(() => saved.value = false, 3000)
  } finally {
    saving.value = false
  }
}
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.3s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
