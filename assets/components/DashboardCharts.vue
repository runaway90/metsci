<template>
  <div>
    <!-- Loading -->
    <div v-if="loading" class="flex items-center justify-center py-16 gap-2 text-slate-400 text-sm">
      <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
      </svg>
      Loading charts…
    </div>

    <div v-else-if="!hasData" class="text-center py-16 text-sm text-slate-400">
      No metric data yet. Add checkpoints with values to see charts.
    </div>

    <div v-else>
      <!-- Tabs -->
      <div class="flex gap-1 border-b border-slate-200 mb-6">
        <button @click="tab = 'compare'"
                :class="tab === 'compare'
                  ? 'border-b-2 border-indigo-500 text-indigo-600 font-semibold'
                  : 'text-slate-500 hover:text-slate-700'"
                class="px-4 py-2.5 text-sm transition-colors -mb-px flex items-center gap-2">
          Cross-project comparison
          <span v-if="comparable.length"
                class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-indigo-100 text-indigo-600">
            {{ comparable.length }}
          </span>
        </button>
        <button @click="tab = 'projects'"
                :class="tab === 'projects'
                  ? 'border-b-2 border-indigo-500 text-indigo-600 font-semibold'
                  : 'text-slate-500 hover:text-slate-700'"
                class="px-4 py-2.5 text-sm transition-colors -mb-px">
          By project
        </button>
      </div>

      <!-- Tab: Comparison -->
      <div v-if="tab === 'compare'">
        <div v-if="comparable.length === 0"
             class="text-center py-12 text-sm text-slate-400">
          No metrics appear in more than one project yet.
        </div>
        <div v-else class="grid grid-cols-2 gap-5">
          <div v-for="metric in comparable" :key="metric.name"
               class="bg-white rounded-xl border border-slate-100 p-4 shadow-sm">
            <div class="flex items-start justify-between mb-3">
              <div>
                <h4 class="text-sm font-semibold text-slate-700">{{ metric.name }}</h4>
                <p v-if="metric.unit" class="text-xs text-slate-400 mt-0.5">{{ metric.unit }}</p>
              </div>
              <span class="text-[10px] px-2 py-1 bg-indigo-50 text-indigo-500 rounded-full font-semibold shrink-0 ml-2">
                {{ metric.series.length }} projects
              </span>
            </div>
            <apexchart
              type="line"
              height="160"
              :options="compareOptions(metric)"
              :series="compareSeries(metric)"
            />
            <!-- Project legend -->
            <div class="flex flex-wrap gap-3 mt-2">
              <span v-for="(s, i) in metric.series" :key="s.projectId"
                    class="flex items-center gap-1.5 text-[11px] text-slate-500">
                <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="{ background: COLORS[i % COLORS.length] }"></span>
                <span class="truncate max-w-32">{{ s.projectTitle }}</span>
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Tab: By project -->
      <div v-if="tab === 'projects'" class="space-y-8">
        <div v-if="byProject.length === 0" class="text-center py-12 text-sm text-slate-400">
          All metrics appear across multiple projects — see the Comparison tab.
        </div>
        <div v-for="proj in byProject" :key="proj.projectId">
          <div class="flex items-center gap-2 mb-3">
            <div class="w-6 h-6 rounded-md bg-indigo-600 flex items-center justify-center text-white text-[10px] font-bold shrink-0">
              {{ proj.projectTitle[0] }}
            </div>
            <h3 class="text-sm font-semibold text-slate-700 truncate">{{ proj.projectTitle }}</h3>
            <span class="text-xs text-slate-400">· {{ proj.metrics.length }} metrics</span>
          </div>
          <div class="grid grid-cols-3 gap-4">
            <div v-for="metric in proj.metrics" :key="metric.name"
                 class="bg-white rounded-xl border border-slate-100 p-3 shadow-sm">
              <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-slate-600 truncate">
                  {{ metric.name }}
                  <span v-if="metric.unit" class="text-slate-400 font-normal ml-1">{{ metric.unit }}</span>
                </span>
                <span v-if="trend(metric) !== null"
                      class="text-xs font-semibold px-1.5 py-0.5 rounded-full shrink-0 ml-1"
                      :class="trend(metric) > 0 ? 'bg-emerald-50 text-emerald-600' : trend(metric) < 0 ? 'bg-red-50 text-red-500' : 'bg-slate-100 text-slate-400'">
                  {{ trend(metric) > 0 ? '+' : '' }}{{ trend(metric).toFixed(1) }}
                </span>
              </div>
              <apexchart
                type="area"
                height="80"
                :options="areaOptions(proj.checkpoints, metric)"
                :series="[{ name: metric.name, data: metric.values.map(v => v ?? null) }]"
              />
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import VueApexCharts from 'vue3-apexcharts'

const apexchart = VueApexCharts

const COLORS = ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4']

const loading    = ref(true)
const tab        = ref('compare')
const comparable = ref([])
const byProject  = ref([])

const hasData = computed(() => comparable.value.length > 0 || byProject.value.length > 0)

onMounted(async () => {
  try {
    const res = await fetch('/dashboard/charts', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    const data = await res.json()
    comparable.value = data.comparable
    byProject.value  = data.byProject
    if (comparable.value.length === 0) tab.value = 'projects'
  } finally {
    loading.value = false
  }
})

function compareSeries(metric) {
  return metric.series.map(s => ({
    name: s.projectTitle,
    data: s.data.map(p => ({ x: new Date(p.x).getTime(), y: p.y })),
  }))
}

function compareOptions(metric) {
  return {
    chart: { type: 'line', toolbar: { show: false }, animations: { speed: 400 }, background: 'transparent' },
    stroke: { curve: 'smooth', width: 2 },
    colors: COLORS,
    legend: { show: false },
    markers: { size: 3, strokeWidth: 2, strokeColors: '#fff' },
    xaxis: {
      type: 'datetime',
      labels: { style: { fontSize: '10px', colors: '#94a3b8' }, datetimeUTC: false },
      axisBorder: { show: false },
      axisTicks: { show: false },
    },
    yaxis: {
      labels: {
        style: { fontSize: '10px', colors: '#94a3b8' },
        formatter: v => v !== null ? (+v.toFixed(2)).toString() : '',
      },
    },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 3, xaxis: { lines: { show: false } } },
    tooltip: {
      theme: 'light',
      x: { format: 'dd MMM yyyy' },
      y: { formatter: v => `${v} ${metric.unit}`.trim() },
    },
    dataLabels: { enabled: false },
  }
}

function areaOptions(checkpoints, metric) {
  return {
    chart: { toolbar: { show: false }, animations: { speed: 300 }, sparkline: { enabled: false }, background: 'transparent' },
    stroke: { curve: 'smooth', width: 2 },
    colors: ['#6366f1'],
    fill: { type: 'gradient', gradient: { opacityFrom: 0.15, opacityTo: 0, stops: [0, 100] } },
    markers: { size: 3, colors: ['#6366f1'], strokeColors: '#fff', strokeWidth: 2 },
    xaxis: {
      categories: checkpoints,
      labels: { style: { fontSize: '9px', colors: '#94a3b8' }, rotate: 0 },
      axisBorder: { show: false },
      axisTicks: { show: false },
    },
    yaxis: {
      labels: {
        style: { fontSize: '9px', colors: '#94a3b8' },
        formatter: v => v !== null ? (+v.toFixed(1)).toString() : '',
      },
    },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 3, xaxis: { lines: { show: false } } },
    tooltip: {
      theme: 'light',
      y: { formatter: v => v !== null ? `${v} ${metric.unit}`.trim() : 'N/A' },
    },
    dataLabels: { enabled: false },
  }
}

function trend(metric) {
  const valid = metric.values.filter(v => v !== null)
  if (valid.length < 2) return null
  return valid[valid.length - 1] - valid[valid.length - 2]
}
</script>
