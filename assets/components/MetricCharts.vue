<template>
  <div class="p-6">
    <div v-if="loading" class="flex items-center gap-2 py-8 justify-center text-slate-400 text-sm">
      <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
      </svg>
      Loading charts...
    </div>

    <div v-else-if="!hasData" class="text-center py-8 text-sm text-slate-400">
      No metric data yet. Add values and run checkpoints.
    </div>

    <div v-else>
      <div v-for="value in chartData" :key="value.name" class="mb-8 last:mb-0">
        <div class="flex items-center gap-2 mb-4">
          <span class="w-2 h-2 rounded-full bg-indigo-400 shrink-0"></span>
          <h4 class="text-xs font-bold text-indigo-600 uppercase tracking-widest">{{ value.name }}</h4>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div v-for="metric in value.metrics" :key="metric.name"
               class="bg-slate-50/60 rounded-xl p-4 border border-slate-100">
            <div class="flex items-center justify-between mb-2">
              <span class="text-xs font-semibold text-slate-600">
                {{ metric.name }}
                <span v-if="metric.unit" class="text-slate-400 font-normal ml-1">{{ metric.unit }}</span>
              </span>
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
            </div>
            <apexchart
              type="area"
              height="100"
              :options="getChartOptions(metric)"
              :series="[{ name: metric.name, data: metric.numericValues }]"
            />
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

const props = defineProps({
  chartsUrl: String,
})

const loading = ref(true)
const checkpoints = ref([])
const rawValues = ref([])

onMounted(async () => {
  try {
    const res = await fetch(props.chartsUrl)
    const data = await res.json()
    checkpoints.value = data.checkpoints
    rawValues.value = data.values
  } finally {
    loading.value = false
  }
})

const hasData = computed(() =>
  rawValues.value.some(v => v.metrics?.some(m => m.values?.some(v => v !== null)))
)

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

function getChartOptions(metric) {
  return {
    chart: {
      toolbar: { show: false },
      animations: { enabled: true, speed: 500 },
      background: 'transparent',
      sparkline: { enabled: false },
    },
    stroke: { curve: 'smooth', width: 2 },
    colors: ['#6366f1'],
    fill: {
      type: 'gradient',
      gradient: { shadeIntensity: 1, opacityFrom: 0.2, opacityTo: 0, stops: [0, 100] },
    },
    markers: { size: 4, colors: ['#6366f1'], strokeColors: '#fff', strokeWidth: 2 },
    xaxis: {
      categories: checkpoints.value,
      labels: { style: { fontSize: '10px', colors: '#94a3b8' }, rotate: -15 },
      axisBorder: { show: false },
      axisTicks: { show: false },
    },
    yaxis: {
      labels: {
        style: { fontSize: '10px', colors: '#94a3b8' },
        formatter: v => v !== null ? v.toFixed(1) : '',
      },
    },
    grid: { borderColor: '#e2e8f0', strokeDashArray: 3, xaxis: { lines: { show: false } } },
    tooltip: {
      theme: 'light',
      y: { formatter: v => v !== null ? `${v} ${metric.unit || ''}`.trim() : 'N/A' },
    },
    dataLabels: { enabled: false },
  }
}
</script>
