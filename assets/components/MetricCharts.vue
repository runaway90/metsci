<template>
  <div>
    <!-- Tab bar -->
    <div class="flex gap-1 px-6 pt-4 border-b border-slate-100">
      <button
        v-for="t in TABS" :key="t.id"
        @click="activeTab = t.id"
        class="px-3 py-1.5 text-xs font-medium rounded-t border-b-2 -mb-px transition-colors"
        :class="activeTab === t.id
          ? 'border-indigo-500 text-indigo-600'
          : 'border-transparent text-slate-400 hover:text-slate-600'"
      >{{ t.label }}</button>
    </div>

    <div v-if="loading" class="flex items-center gap-2 py-10 justify-center text-slate-400 text-sm">
      <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
      </svg>
      Loading…
    </div>

    <template v-else-if="!hasData">
      <div class="text-center py-10 text-sm text-slate-400 px-6">
        No metric data yet. Add values and run checkpoints.
      </div>
    </template>

    <template v-else>
      <!-- ── TRENDS tab ────────────────────────────────────────── -->
      <div v-show="activeTab === 'trends'">

        <!-- AI Analysis bar -->
        <div class="flex items-center gap-3 px-6 py-3 border-b border-slate-100 bg-slate-50/60">
          <button @click="runAnalysis" :disabled="analyzing"
                  class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors disabled:opacity-50">
            <svg v-if="analyzing" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <svg v-else class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z"/>
            </svg>
            {{ analyzing ? 'Analyzing…' : (analysis ? 'Re-analyze' : 'Analyze trends') }}
          </button>
          <span v-if="analyzedAt && !analyzing" class="text-[11px] text-slate-400">Last run: {{ analyzedAt }}</span>
          <span v-if="analyzeError" class="text-[11px] text-red-500">{{ analyzeError }}</span>
        </div>

        <!-- AI results collapsible -->
        <div v-if="analysis" class="mx-6 mt-5 mb-1 rounded-xl border border-indigo-100 overflow-hidden">
          <button @click="trendsExpanded = !trendsExpanded"
                  class="w-full flex items-center justify-between px-4 py-2.5 bg-indigo-50/50 hover:bg-indigo-50/80 transition-colors text-left">
            <div class="flex items-center gap-2">
              <svg class="w-3.5 h-3.5 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z"/>
              </svg>
              <span class="text-xs font-semibold text-indigo-700">AI Trend Analysis</span>
              <span v-if="analyzedAt" class="text-[11px] text-slate-400">· {{ analyzedAt }}</span>
              <span v-if="isTrendsStale"
                    class="flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-100 text-amber-600 rounded">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                </svg>
                Data updated
              </span>
            </div>
            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200"
                 :class="trendsExpanded ? 'rotate-180' : ''"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
            </svg>
          </button>
          <div v-show="trendsExpanded" class="grid grid-cols-2 divide-x divide-y divide-indigo-100 border-t border-indigo-100">
            <div v-for="(text, key) in analysis" :key="key" class="px-4 py-3 bg-indigo-50/20">
              <p class="text-[10px] font-semibold text-indigo-400 uppercase tracking-wide mb-1">
                {{ key.replace(/_/g, ' ') }}
              </p>
              <p class="text-xs text-slate-700 leading-relaxed">{{ text }}</p>
            </div>
          </div>
        </div>

        <div class="p-6">
          <div v-for="value in chartData" :key="value.name" class="mb-8 last:mb-0">
            <div class="flex items-center gap-2 mb-4">
              <span class="w-2 h-2 rounded-full bg-indigo-400 shrink-0"></span>
              <h4 class="text-xs font-bold text-indigo-600 uppercase tracking-widest">{{ value.name }}</h4>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div v-for="metric in value.metrics" :key="metric.id"
                   class="bg-slate-50/60 rounded-xl border border-slate-100 overflow-hidden">
                <!-- Card header -->
                <div class="flex items-center justify-between px-4 pt-4 pb-2">
                  <span class="text-xs font-semibold text-slate-600">
                    {{ metric.name }}
                    <span v-if="metric.unit" class="text-slate-400 font-normal ml-1">{{ metric.unit }}</span>
                  </span>
                  <div class="flex items-center gap-2">
                    <div v-if="metric.trend !== null"
                         class="flex items-center gap-1 text-xs font-semibold px-2 py-0.5 rounded-full"
                         :class="metric.trend > 0 ? 'bg-emerald-50 text-emerald-600' : metric.trend < 0 ? 'bg-red-50 text-red-500' : 'bg-slate-100 text-slate-400'">
                      <svg v-if="metric.trend > 0" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 19.5l15-15m0 0H8.25m11.25 0v11.25"/>
                      </svg>
                      <svg v-else-if="metric.trend < 0" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 4.5l15 15m0 0V8.25m0 11.25H8.25"/>
                      </svg>
                      {{ metric.trend > 0 ? '+' : '' }}{{ metric.trend.toFixed(1) }}
                    </div>
                    <span v-if="metricAnalysisState[metric.id] && isMetricStale(metric.id, metric.values)"
                          class="flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-100 text-amber-600 rounded"
                          title="New data added since last analysis">
                      <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                      </svg>
                      Outdated
                    </span>
                    <button @click="runMetricAnalysis(metric)"
                            :disabled="metricAnalyzing[metric.id]"
                            class="flex items-center gap-1 px-2 py-0.5 text-[11px] font-medium rounded-md transition-colors"
                            :class="metricAnalysisState[metric.id] ? 'text-indigo-500 hover:bg-indigo-50' : 'text-slate-400 hover:text-indigo-500 hover:bg-indigo-50'">
                      <svg v-if="metricAnalyzing[metric.id]" class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                      </svg>
                      <svg v-else class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z"/>
                      </svg>
                      {{ metricAnalyzing[metric.id] ? '' : (metricAnalysisState[metric.id] ? 'Re-analyze' : 'Analyze') }}
                    </button>
                  </div>
                </div>

                <!-- Chart -->
                <div class="px-4 pb-3">
                  <apexchart
                    type="area"
                    height="100"
                    :options="getTrendOptions(metric)"
                    :series="[{ name: metric.name, data: metric.numericValues }]"
                  />
                </div>

                <!-- AI result collapsible -->
                <div v-if="metricAnalysisState[metric.id]" class="border-t border-indigo-100">
                  <!-- Toggle header -->
                  <button @click="metricExpanded[metric.id] = !metricExpanded[metric.id]"
                          class="w-full flex items-center justify-between px-4 py-2 bg-indigo-50/40 hover:bg-indigo-50/70 transition-colors text-left">
                    <div class="flex items-center gap-1.5">
                      <svg class="w-3 h-3 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z"/>
                      </svg>
                      <span class="text-[10px] font-semibold text-indigo-500 uppercase tracking-wide">AI Analysis</span>
                      <span v-if="metricAnalyzedAtState[metric.id]" class="text-[10px] text-slate-400">· {{ metricAnalyzedAtState[metric.id] }}</span>
                      <span v-if="isMetricStale(metric.id, metric.values)"
                            class="text-[10px] font-semibold text-amber-500">· outdated</span>
                    </div>
                    <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200"
                         :class="metricExpanded[metric.id] ? 'rotate-180' : ''"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                    </svg>
                  </button>
                  <!-- Body -->
                  <div v-show="metricExpanded[metric.id]"
                       class="px-4 py-3 space-y-2.5 bg-indigo-50/20">
                    <div v-for="(text, key) in metricAnalysisState[metric.id]" :key="key">
                      <p class="text-[10px] font-semibold text-slate-500 capitalize mb-0.5">{{ key }}</p>
                      <p class="text-[11px] text-slate-600 leading-relaxed">{{ text }}</p>
                    </div>
                  </div>
                </div>

                <!-- Error -->
                <div v-if="!metricAnalysisState[metric.id] && !metricAnalyzing[metric.id] && metricErrors[metric.id]"
                     class="border-t border-red-100 bg-red-50/40 px-4 py-2">
                  <p class="text-[11px] text-red-500">{{ metricErrors[metric.id] }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ── CORRELATIONS tab ──────────────────────────────────── -->
      <div v-show="activeTab === 'correlations'" class="p-6">
        <!-- Metric selectors -->
        <div class="flex items-end gap-3 mb-6">
          <div class="flex-1">
            <label class="block text-[10px] font-semibold text-slate-400 uppercase tracking-wide mb-1">Metric X (horizontal)</label>
            <select v-model="selX"
                    class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-indigo-400 bg-white text-slate-700">
              <option value="">— select metric —</option>
              <option v-for="m in allMetrics" :key="m.key" :value="m.key">{{ m.label }}</option>
            </select>
          </div>
          <div class="flex-1">
            <label class="block text-[10px] font-semibold text-slate-400 uppercase tracking-wide mb-1">Metric Y (vertical)</label>
            <select v-model="selY"
                    class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-indigo-400 bg-white text-slate-700">
              <option value="">— select metric —</option>
              <option v-for="m in allMetrics" :key="m.key" :value="m.key" :disabled="m.key === selX">{{ m.label }}</option>
            </select>
          </div>
          <button v-if="selX && selY && selX === selY" @click="selY = ''"
                  class="px-3 py-2 text-xs text-red-500 border border-red-200 rounded-lg hover:bg-red-50">
            Clear
          </button>
        </div>

        <!-- No selection hint -->
        <div v-if="!selX || !selY" class="text-center py-10 text-sm text-slate-400 border border-dashed border-slate-200 rounded-xl">
          Select two metrics above to see their correlation.
        </div>

        <!-- Not enough shared points -->
        <div v-else-if="scatterPoints.length < 2"
             class="text-center py-10 text-sm text-slate-400 border border-dashed border-slate-200 rounded-xl">
          Not enough checkpoints with data for both metrics (need ≥ 2).
        </div>

        <!-- Chart + stats -->
        <div v-else>
          <!-- Correlation badge -->
          <div class="flex items-center gap-3 mb-4">
            <span class="text-xs text-slate-500">Pearson r =</span>
            <span class="text-sm font-bold px-2.5 py-0.5 rounded-full"
                  :class="corrStrengthClass">
              {{ pearsonR !== null ? pearsonR.toFixed(3) : '—' }}
            </span>
            <span class="text-xs text-slate-400">{{ corrDescription }}</span>
          </div>

          <apexchart
            type="scatter"
            height="320"
            :options="scatterOptions"
            :series="[{ name: 'checkpoints', data: scatterPoints }]"
          />
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import VueApexCharts from 'vue3-apexcharts'

const apexchart = VueApexCharts

const TABS = [
  { id: 'trends',       label: 'Trends' },
  { id: 'correlations', label: 'Correlations' },
]

const props = defineProps({
  chartsUrl:          String,
  analyzeTrendsUrl:   String,
  existingAnalysis:   { type: Object, default: null },
  analyzedAt:         { type: String, default: null },
  trendsAnalyzedAtTs: { type: Number, default: null },
})

const loading       = ref(true)
const checkpoints   = ref([])
const cpTimestamps  = ref([])
const rawValues     = ref([])
const activeTab     = ref('trends')
const selX        = ref('')
const selY        = ref('')

const analysis       = ref(props.existingAnalysis)
const analyzedAt     = ref(props.analyzedAt)
const analyzing      = ref(false)
const analyzeError   = ref('')
const trendsExpanded = ref(!!props.existingAnalysis)

const metricAnalysisState   = ref({})
const metricAnalyzedAtState = ref({})
const metricAnalyzedAtTs    = ref({})
const metricAnalyzing       = ref({})
const metricErrors          = ref({})
const metricExpanded        = ref({})

onMounted(async () => {
  try {
    const res  = await fetch(props.chartsUrl)
    const data = await res.json()
    checkpoints.value  = data.checkpoints
    cpTimestamps.value = data.cpTimestamps ?? []
    rawValues.value    = data.values

    // seed per-metric analysis state from server-side data
    data.values?.forEach(v => v.metrics?.forEach(m => {
      if (m.id) {
        metricAnalysisState.value[m.id]   = m.analysis ?? null
        metricAnalyzedAtState.value[m.id] = m.analyzedAt ?? null
        metricAnalyzedAtTs.value[m.id]    = m.analyzedAtTs ?? null
        metricAnalyzing.value[m.id]       = false
      }
    }))
  } finally {
    loading.value = false
  }
})

const hasData = computed(() =>
  rawValues.value.some(v => v.metrics?.some(m => m.values?.some(v => v !== null)))
)

// ── Staleness ────────────────────────────────────────────────────────────────

function lastDataTs(metricValues) {
  for (let i = cpTimestamps.value.length - 1; i >= 0; i--) {
    if (metricValues[i] !== null && metricValues[i] !== undefined) {
      return cpTimestamps.value[i]
    }
  }
  return null
}

function isMetricStale(metricId, metricValues) {
  const ats = metricAnalyzedAtTs.value[metricId]
  if (!ats) return false
  const ldt = lastDataTs(metricValues)
  return ldt !== null && ldt > ats
}

const isTrendsStale = computed(() => {
  const ats = props.trendsAnalyzedAtTs
  if (!ats) return false
  const last = cpTimestamps.value[cpTimestamps.value.length - 1]
  return last !== undefined && last > ats
})

// ── Trends ────────────────────────────────────────────────────────────────────

const chartData = computed(() =>
  rawValues.value.map(value => ({
    name: value.name,
    metrics: value.metrics.map(metric => {
      const numericValues = metric.values.map(v => v !== null ? parseFloat(v) : null)
      const valid = numericValues.filter(v => v !== null)
      const trend = valid.length >= 2 ? valid[valid.length - 1] - valid[valid.length - 2] : null
      return { ...metric, numericValues, trend }
    }),
  }))
)

function getTrendOptions(metric) {
  return {
    chart: { toolbar: { show: false }, animations: { enabled: true, speed: 500 }, background: 'transparent' },
    stroke: { curve: 'smooth', width: 2 },
    colors: ['#6366f1'],
    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.2, opacityTo: 0, stops: [0, 100] } },
    markers: { size: 4, colors: ['#6366f1'], strokeColors: '#fff', strokeWidth: 2 },
    xaxis: {
      categories: checkpoints.value,
      labels: { style: { fontSize: '10px', colors: '#94a3b8' }, rotate: -15 },
      axisBorder: { show: false },
      axisTicks: { show: false },
    },
    yaxis: { labels: { style: { fontSize: '10px', colors: '#94a3b8' }, formatter: v => v !== null ? v.toFixed(1) : '' } },
    grid: { borderColor: '#e2e8f0', strokeDashArray: 3, xaxis: { lines: { show: false } } },
    tooltip: { theme: 'light', y: { formatter: v => v !== null ? `${v} ${metric.unit || ''}`.trim() : 'N/A' } },
    dataLabels: { enabled: false },
  }
}

// ── Trend analysis ────────────────────────────────────────────────────────────

async function runAnalysis() {
  analyzing.value = true
  analyzeError.value = ''
  try {
    const res = await fetch(props.analyzeTrendsUrl, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
    if (!res.ok) throw new Error(`Server error ${res.status}`)
    const data = await res.json()
    analysis.value       = data.analysis
    analyzedAt.value     = data.analyzedAt
    trendsExpanded.value = true
  } catch (e) {
    analyzeError.value = e.message || 'Analysis failed'
  } finally {
    analyzing.value = false
  }
}

async function runMetricAnalysis(metric) {
  metricAnalyzing.value[metric.id]  = true
  metricErrors.value[metric.id]     = null
  try {
    const res = await fetch(metric.analyzeUrl, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
    if (!res.ok) throw new Error(`Server error ${res.status}`)
    const data = await res.json()
    metricAnalysisState.value[metric.id]   = data.analysis
    metricAnalyzedAtState.value[metric.id] = data.analyzedAt
    metricAnalyzedAtTs.value[metric.id]    = Math.floor(Date.now() / 1000)
    metricExpanded.value[metric.id]        = true
  } catch (e) {
    metricErrors.value[metric.id] = e.message || 'Analysis failed'
  } finally {
    metricAnalyzing.value[metric.id] = false
  }
}

// ── Correlations ──────────────────────────────────────────────────────────────

const allMetrics = computed(() => {
  const result = []
  rawValues.value.forEach(value => {
    value.metrics.forEach(metric => {
      const key = `${value.name}||${metric.name}`
      result.push({ key, label: `${value.name} — ${metric.name}`, unit: metric.unit, values: metric.values })
    })
  })
  return result
})

function metricByKey(key) {
  return allMetrics.value.find(m => m.key === key) ?? null
}

const scatterPoints = computed(() => {
  if (!selX.value || !selY.value) return []
  const mx = metricByKey(selX.value)
  const my = metricByKey(selY.value)
  if (!mx || !my) return []
  const points = []
  checkpoints.value.forEach((cp, i) => {
    const vx = mx.values[i]
    const vy = my.values[i]
    if (vx !== null && vy !== null) {
      points.push({ x: parseFloat(vx), y: parseFloat(vy), cp })
    }
  })
  return points
})

const pearsonR = computed(() => {
  const pts = scatterPoints.value
  if (pts.length < 2) return null
  const n  = pts.length
  const xs = pts.map(p => p.x)
  const ys = pts.map(p => p.y)
  const mx = xs.reduce((a, b) => a + b, 0) / n
  const my = ys.reduce((a, b) => a + b, 0) / n
  let num = 0, dx2 = 0, dy2 = 0
  pts.forEach(p => {
    const dx = p.x - mx, dy = p.y - my
    num += dx * dy
    dx2 += dx * dx
    dy2 += dy * dy
  })
  const denom = Math.sqrt(dx2 * dy2)
  return denom === 0 ? 0 : num / denom
})

const corrStrengthClass = computed(() => {
  const r = pearsonR.value
  if (r === null) return 'bg-slate-100 text-slate-400'
  const abs = Math.abs(r)
  if (abs >= 0.7) return r > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-600'
  if (abs >= 0.4) return 'bg-amber-100 text-amber-700'
  return 'bg-slate-100 text-slate-500'
})

const corrDescription = computed(() => {
  const r = pearsonR.value
  if (r === null) return ''
  const abs = Math.abs(r)
  const dir = r > 0 ? 'positive' : 'negative'
  if (abs >= 0.7) return `Strong ${dir} correlation`
  if (abs >= 0.4) return `Moderate ${dir} correlation`
  if (abs >= 0.2) return `Weak ${dir} correlation`
  return 'No meaningful correlation'
})

const scatterOptions = computed(() => {
  const mx = metricByKey(selX.value)
  const my = metricByKey(selY.value)
  const xLabel = mx ? mx.label.split(' — ')[1] + (mx.unit ? ` (${mx.unit})` : '') : ''
  const yLabel = my ? my.label.split(' — ')[1] + (my.unit ? ` (${my.unit})` : '') : ''
  return {
    chart: { toolbar: { show: false }, background: 'transparent', zoom: { enabled: true } },
    colors: ['#6366f1'],
    markers: { size: 7, strokeColors: '#fff', strokeWidth: 2 },
    xaxis: {
      title: { text: xLabel, style: { fontSize: '11px', color: '#64748b', fontWeight: 600 } },
      labels: { style: { fontSize: '11px', colors: '#94a3b8' } },
      axisBorder: { show: false },
      axisTicks: { show: false },
    },
    yaxis: {
      title: { text: yLabel, style: { fontSize: '11px', color: '#64748b', fontWeight: 600 } },
      labels: { style: { fontSize: '11px', colors: '#94a3b8' } },
    },
    grid: { borderColor: '#e2e8f0', strokeDashArray: 3 },
    tooltip: {
      custom({ series, seriesIndex, dataPointIndex }) {
        const pt = scatterPoints.value[dataPointIndex]
        const xu = mx?.unit ? ` ${mx.unit}` : ''
        const yu = my?.unit ? ` ${my.unit}` : ''
        return `<div class="px-3 py-2 text-xs text-slate-700 bg-white shadow rounded">
          <div class="font-semibold mb-1 text-indigo-600">${pt?.cp ?? ''}</div>
          <div>${xLabel}: <strong>${pt?.x}${xu}</strong></div>
          <div>${yLabel}: <strong>${pt?.y}${yu}</strong></div>
        </div>`
      },
    },
    dataLabels: {
      enabled: true,
      formatter(val, opts) {
        return scatterPoints.value[opts.dataPointIndex]?.cp ?? ''
      },
      offsetY: -10,
      style: { fontSize: '9px', colors: ['#64748b'], fontWeight: 400 },
      background: { enabled: false },
    },
  }
})
</script>
