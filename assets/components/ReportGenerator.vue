<template>
  <div class="space-y-5">

    <!-- Project selector -->
    <div class="bg-white border border-slate-200 rounded-xl p-6">
      <label class="block text-xs font-semibold text-slate-500 mb-1.5">Project</label>
      <select v-model="selectedProjectId" @change="loadMetrics"
              class="form-input w-full max-w-sm text-sm">
        <option value="">— select a project —</option>
        <option v-for="p in props.projects" :key="p.id" :value="p.id">{{ p.title }}</option>
      </select>
    </div>

    <!-- Content selector -->
    <div v-if="selectedProjectId && !loadingMetrics" class="bg-white border border-slate-200 rounded-xl overflow-hidden">

      <!-- Options bar -->
      <div class="px-6 py-4 border-b border-slate-100 space-y-3">
        <p class="text-xs font-semibold text-slate-600 uppercase tracking-widest">Report options</p>

        <label v-if="hasTrends" class="flex items-center gap-3 cursor-pointer group">
          <div @click="includeTrends = !includeTrends"
               class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200"
               :class="includeTrends ? 'bg-indigo-500' : 'bg-slate-200'">
            <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200"
                  :class="includeTrends ? 'translate-x-4' : 'translate-x-0'"/>
          </div>
          <div>
            <span class="text-sm font-medium text-slate-700">Project trends analysis</span>
            <p class="text-xs text-slate-400">Include the AI-generated overall project trend report</p>
          </div>
        </label>

        <label class="flex items-center gap-3 cursor-pointer">
          <div @click="includeMetricAnalysis = !includeMetricAnalysis"
               class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200"
               :class="includeMetricAnalysis ? 'bg-indigo-500' : 'bg-slate-200'">
            <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200"
                  :class="includeMetricAnalysis ? 'translate-x-4' : 'translate-x-0'"/>
          </div>
          <div>
            <span class="text-sm font-medium text-slate-700">Per-metric AI analysis</span>
            <p class="text-xs text-slate-400">Include AI analysis blocks under each metric where available</p>
          </div>
        </label>
      </div>

      <!-- Metric groups -->
      <div class="divide-y divide-slate-100">
        <div v-for="group in groups" :key="group.name" class="px-6 py-4">

          <!-- Group header with select-all -->
          <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-slate-700 uppercase tracking-widest">{{ group.name }}</span>
            <div class="flex gap-2">
              <button @click="selectGroup(group, true)" type="button"
                      class="text-[11px] text-indigo-500 hover:text-indigo-700 font-medium">All</button>
              <span class="text-slate-300 text-[11px]">·</span>
              <button @click="selectGroup(group, false)" type="button"
                      class="text-[11px] text-slate-400 hover:text-slate-600 font-medium">None</button>
            </div>
          </div>

          <!-- Metric checkboxes -->
          <div class="space-y-2">
            <label v-for="metric in group.metrics" :key="metric.id"
                   class="flex items-center gap-3 cursor-pointer group/metric">
              <input type="checkbox"
                     :value="metric.id"
                     v-model="selectedMetricIds"
                     class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"/>
              <span class="text-sm text-slate-700 group-hover/metric:text-slate-900">{{ metric.name }}</span>
              <span v-if="metric.unit" class="text-xs text-slate-400">{{ metric.unit }}</span>
              <span v-if="metric.hasAnalysis && includeMetricAnalysis"
                    class="ml-auto flex items-center gap-1 text-[10px] text-indigo-400 font-medium">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z"/>
                </svg>
                AI
              </span>
            </label>
          </div>
        </div>
      </div>

      <!-- Footer: selected count + generate -->
      <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-between">
        <div class="text-sm text-slate-500">
          <span class="font-semibold text-slate-700">{{ selectedMetricIds.length }}</span>
          metric{{ selectedMetricIds.length !== 1 ? 's' : '' }} selected
        </div>
        <button @click="generate" :disabled="generating || selectedMetricIds.length === 0"
                class="flex items-center gap-2 px-5 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors disabled:opacity-50">
          <svg v-if="generating" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
          </svg>
          <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m.75 12l3 3m0 0l3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
          </svg>
          {{ generating ? 'Generating…' : 'Download PDF' }}
        </button>
      </div>
    </div>

    <!-- Loading state -->
    <div v-if="loadingMetrics" class="flex items-center gap-2 text-sm text-slate-400 px-2">
      <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
      </svg>
      Loading metrics…
    </div>

    <!-- Error -->
    <div v-if="error" class="flex items-center gap-2 px-4 py-3 bg-red-50 text-red-600 text-sm rounded-xl border border-red-200">
      <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
      </svg>
      {{ error }}
    </div>

    <!-- Empty state -->
    <div v-if="!selectedProjectId" class="flex flex-col items-center justify-center py-20 text-slate-300">
      <svg class="w-12 h-12 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
      </svg>
      <p class="text-sm font-medium text-slate-400">Select a project to configure the report</p>
    </div>

  </div>
</template>

<script setup>
import { ref } from 'vue'

const props = defineProps({
  projects:     { type: Array, default: () => [] },
  metricsUrl:   String,
  generateUrl:  String,
})

const selectedProjectId   = ref('')
const groups              = ref([])
const selectedMetricIds   = ref([])
const hasTrends           = ref(false)
const includeTrends       = ref(true)
const includeMetricAnalysis = ref(true)
const loadingMetrics      = ref(false)
const generating          = ref(false)
const error               = ref('')

async function loadMetrics() {
  groups.value = []
  selectedMetricIds.value = []
  hasTrends.value = false
  error.value = ''
  if (!selectedProjectId.value) return

  loadingMetrics.value = true
  try {
    const res  = await fetch(`${props.metricsUrl}?id=${selectedProjectId.value}`, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
    const data = await res.json()
    groups.value  = data.groups ?? []
    hasTrends.value = data.hasTrends ?? false
    // Select all metrics by default
    selectedMetricIds.value = groups.value.flatMap(g => g.metrics.map(m => m.id))
  } catch {
    error.value = 'Failed to load metrics.'
  } finally {
    loadingMetrics.value = false
  }
}

function selectGroup(group, select) {
  const ids = group.metrics.map(m => m.id)
  if (select) {
    ids.forEach(id => { if (!selectedMetricIds.value.includes(id)) selectedMetricIds.value.push(id) })
  } else {
    selectedMetricIds.value = selectedMetricIds.value.filter(id => !ids.includes(id))
  }
}

async function generate() {
  if (!selectedMetricIds.value.length) return
  generating.value = true
  error.value = ''
  try {
    const res = await fetch(props.generateUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({
        projectId:            selectedProjectId.value,
        metricIds:            selectedMetricIds.value,
        includeTrends:        includeTrends.value,
        includeMetricAnalysis: includeMetricAnalysis.value,
      }),
    })
    if (!res.ok) throw new Error(`Server error ${res.status}`)
    const blob = await res.blob()
    const url  = URL.createObjectURL(blob)
    const a    = document.createElement('a')
    a.href     = url
    // Extract filename from Content-Disposition if available
    const cd   = res.headers.get('Content-Disposition') ?? ''
    const match = cd.match(/filename="([^"]+)"/)
    a.download = match ? match[1] : 'metsci-report.pdf'
    document.body.appendChild(a)
    a.click()
    document.body.removeChild(a)
    URL.revokeObjectURL(url)
  } catch (e) {
    error.value = e.message
  } finally {
    generating.value = false
  }
}
</script>
