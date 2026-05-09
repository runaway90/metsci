<template>
  <div :class="aiPanelOpen && comparison ? 'flex gap-6 items-start' : ''">

    <!-- ── Main column ─────────────────────────────── -->
    <div :class="aiPanelOpen && comparison ? 'flex-1 min-w-0 space-y-6' : 'max-w-5xl space-y-6'">

      <!-- Selector card -->
      <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-5">
        <div class="flex items-start justify-between gap-4">
          <div class="flex-1 space-y-5">
            <!-- Project -->
            <div>
              <label class="block text-xs font-semibold text-slate-500 mb-1.5">Project</label>
              <select v-model="selectedProjectId" @change="onProjectChange" class="form-input w-full max-w-sm text-sm">
                <option value="">— select a project —</option>
                <option v-for="p in props.projects" :key="p.id" :value="p.id">{{ p.title }}</option>
              </select>
            </div>

            <!-- Checkpoints -->
            <div v-if="selectedProjectId" class="grid grid-cols-[1fr_40px_1fr] items-end gap-3 max-w-2xl">
              <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1.5">
                  <span class="inline-flex items-center gap-1.5">
                    <span class="w-5 h-5 rounded-full bg-indigo-100 text-indigo-600 text-[10px] font-bold flex items-center justify-center">A</span>
                    Baseline
                  </span>
                </label>
                <select v-model="fromId" class="form-input w-full text-sm" :disabled="!checkpoints.length">
                  <option value="">— select —</option>
                  <option v-for="cp in checkpointsForA" :key="cp.id" :value="cp.id">{{ cp.title }} · {{ cp.date }}</option>
                </select>
              </div>
              <div class="flex items-center justify-center pb-1">
                <svg class="w-5 h-5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 8.25L21 12m0 0l-3.75 3.75M21 12H3"/>
                </svg>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1.5">
                  <span class="inline-flex items-center gap-1.5">
                    <span class="w-5 h-5 rounded-full bg-violet-100 text-violet-600 text-[10px] font-bold flex items-center justify-center">B</span>
                    Comparison
                  </span>
                </label>
                <select v-model="toId" class="form-input w-full text-sm" :disabled="!checkpoints.length">
                  <option value="">— select —</option>
                  <option v-for="cp in checkpointsForB" :key="cp.id" :value="cp.id">{{ cp.title }} · {{ cp.date }}</option>
                </select>
              </div>
            </div>

            <div v-if="loadingCheckpoints" class="flex items-center gap-2 text-sm text-slate-400">
              <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
              </svg>
              Loading checkpoints…
            </div>
          </div>

          <!-- AI toggle button (visible when comparison loaded) -->
          <div v-if="comparison" class="shrink-0">
            <button @click="aiPanelOpen = !aiPanelOpen" type="button"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg border text-xs font-semibold transition-colors"
                    :class="aiPanelOpen
                      ? 'bg-indigo-600 text-white border-indigo-600'
                      : 'bg-white text-indigo-600 border-indigo-200 hover:bg-indigo-50'">
              <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z"/>
              </svg>
              AI Analysis
            </button>
          </div>
        </div>
      </div>

      <!-- Loading comparison -->
      <div v-if="loadingData" class="flex items-center justify-center py-16 text-slate-400">
        <svg class="w-5 h-5 animate-spin mr-2.5" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
        </svg>
        <span class="text-sm font-medium">Computing comparison…</span>
      </div>

      <template v-if="comparison">
        <!-- Summary bar -->
        <div class="flex items-center gap-4 px-5 py-3 bg-white border border-slate-200 rounded-xl text-sm">
          <div class="flex items-center gap-2 text-slate-500 font-medium mr-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>
            </svg>
            Summary
          </div>
          <span v-if="summary.up > 0" class="flex items-center gap-1 px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-full text-xs font-semibold">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18"/></svg>
            {{ summary.up }} increased
          </span>
          <span v-if="summary.down > 0" class="flex items-center gap-1 px-2.5 py-1 bg-red-50 text-red-600 rounded-full text-xs font-semibold">
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3"/></svg>
            {{ summary.down }} decreased
          </span>
          <span v-if="summary.flat > 0" class="flex items-center gap-1 px-2.5 py-1 bg-slate-100 text-slate-500 rounded-full text-xs font-semibold">{{ summary.flat }} unchanged</span>
          <span v-if="summary.missing > 0" class="flex items-center gap-1 px-2.5 py-1 bg-amber-50 text-amber-600 rounded-full text-xs font-semibold">{{ summary.missing }} partial</span>
        </div>

        <!-- Comparison groups -->
        <div v-for="group in comparison.groups" :key="group.name" class="bg-white border border-slate-200 rounded-xl overflow-hidden">
          <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex items-center gap-2">
            <span class="text-xs font-semibold text-slate-700">{{ group.name }}</span>
            <span class="text-xs text-slate-400 ml-auto">{{ group.metrics.length }} metric{{ group.metrics.length !== 1 ? 's' : '' }}</span>
          </div>
          <div class="grid grid-cols-[2fr_1fr_1fr_1fr] text-[10px] font-semibold uppercase tracking-widest text-slate-400 px-5 py-2.5 border-b border-slate-100">
            <div>Metric</div>
            <div class="flex items-center gap-1.5">
              <span class="w-4 h-4 rounded-full bg-indigo-100 text-indigo-600 text-[9px] font-bold flex items-center justify-center shrink-0">A</span>
              {{ comparison.from.title }}
            </div>
            <div class="flex items-center gap-1.5">
              <span class="w-4 h-4 rounded-full bg-violet-100 text-violet-600 text-[9px] font-bold flex items-center justify-center shrink-0">B</span>
              {{ comparison.to.title }}
            </div>
            <div>Change</div>
          </div>
          <div v-for="(metric, i) in group.metrics" :key="metric.name"
               class="grid grid-cols-[2fr_1fr_1fr_1fr] px-5 py-3.5 items-center"
               :class="i % 2 === 0 ? 'bg-white' : 'bg-slate-50/50'">
            <div>
              <span class="text-sm font-medium text-slate-800">{{ metric.name }}</span>
              <span v-if="metric.unit" class="ml-1.5 text-xs text-slate-400">{{ metric.unit }}</span>
            </div>
            <div class="text-sm text-slate-700 font-mono">
              <span v-if="metric.fromValue !== null">{{ formatValue(metric.fromValue) }}</span>
              <span v-else class="text-slate-300">—</span>
            </div>
            <div class="text-sm text-slate-700 font-mono">
              <span v-if="metric.toValue !== null">{{ formatValue(metric.toValue) }}</span>
              <span v-else class="text-slate-300">—</span>
            </div>
            <div>
              <template v-if="metric.delta !== null">
                <span v-if="metric.delta > 0" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold">
                  <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18"/></svg>
                  +{{ formatValue(metric.delta) }}<span v-if="metric.deltaPercent !== null" class="font-normal opacity-70">&nbsp;(+{{ metric.deltaPercent }}%)</span>
                </span>
                <span v-else-if="metric.delta < 0" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-red-50 text-red-600 text-xs font-semibold">
                  <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3"/></svg>
                  {{ formatValue(metric.delta) }}<span v-if="metric.deltaPercent !== null" class="font-normal opacity-70">&nbsp;({{ metric.deltaPercent }}%)</span>
                </span>
                <span v-else class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-100 text-slate-500 text-xs font-medium">
                  <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14"/></svg>
                  no change
                </span>
              </template>
              <span v-else class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-amber-50 text-amber-600 text-xs font-medium">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                partial
              </span>
            </div>
          </div>
        </div>
      </template>

      <!-- Initial empty state -->
      <div v-else-if="!selectedProjectId && !loadingData" class="flex flex-col items-center justify-center py-20 text-slate-300">
        <svg class="w-12 h-12 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>
        </svg>
        <p class="text-sm font-medium text-slate-400">Pick a project to get started</p>
      </div>
    </div>

    <!-- ── AI Panel ──────────────────────────────────── -->
    <div v-if="aiPanelOpen && comparison"
         class="w-96 shrink-0 sticky top-6 bg-white border border-slate-200 rounded-xl overflow-hidden">

      <!-- Header -->
      <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
        <div class="flex items-center gap-2">
          <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z"/>
          </svg>
          <span class="text-sm font-semibold text-slate-800">AI Analysis</span>
        </div>
        <button @click="aiPanelOpen = false" class="text-slate-400 hover:text-slate-600">
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
          </svg>
        </button>
      </div>

      <div class="p-5 space-y-4 max-h-[calc(100vh-160px)] overflow-y-auto">

        <!-- Metric selector -->
        <div>
          <div class="flex items-center justify-between mb-2">
            <label class="text-xs font-semibold text-slate-500">Metrics to analyze</label>
            <div class="flex gap-2 text-[11px]">
              <button @click="aiMetricIds = allComparedMetrics.map(m => m.id)" class="text-indigo-500 hover:text-indigo-700 font-medium">All</button>
              <span class="text-slate-300">·</span>
              <button @click="aiMetricIds = []" class="text-slate-400 hover:text-slate-600 font-medium">None</button>
            </div>
          </div>
          <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
            <label v-for="m in allComparedMetrics" :key="m.id"
                   class="flex items-center gap-2.5 cursor-pointer px-2 py-1.5 rounded-lg hover:bg-slate-50">
              <input type="checkbox" :value="m.id" v-model="aiMetricIds"
                     class="w-3.5 h-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"/>
              <span class="text-xs text-slate-700 leading-snug">{{ m.name }}</span>
              <span v-if="m.unit" class="text-[10px] text-slate-400">{{ m.unit }}</span>
            </label>
          </div>
        </div>

        <!-- Analyze button -->
        <button @click="runAnalysis" :disabled="aiLoading || !aiMetricIds.length" type="button"
                class="w-full flex items-center justify-center gap-2 py-2.5 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 transition-colors disabled:opacity-50">
          <svg v-if="aiLoading" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
          </svg>
          <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z"/>
          </svg>
          {{ aiLoading ? 'Analyzing…' : 'Run analysis' }}
        </button>

        <p v-if="aiError" class="text-xs text-red-500 px-1">{{ aiError }}</p>

        <!-- Result -->
        <div v-if="aiResult" class="space-y-4">
          <div class="border-t border-slate-100 pt-4">

            <!-- Summary -->
            <p class="text-sm text-slate-700 leading-relaxed">{{ aiResult.summary }}</p>

            <!-- Highlights -->
            <div v-if="aiResult.highlights?.length" class="mt-4">
              <p class="text-[10px] font-semibold text-emerald-600 uppercase tracking-widest mb-2 flex items-center gap-1">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18"/></svg>
                Highlights
              </p>
              <ul class="space-y-1.5">
                <li v-for="h in aiResult.highlights" :key="h"
                    class="flex items-start gap-2 text-xs text-slate-600 leading-snug">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mt-1.5 shrink-0"/>
                  {{ h }}
                </li>
              </ul>
            </div>

            <!-- Concerns -->
            <div v-if="aiResult.concerns?.length" class="mt-4">
              <p class="text-[10px] font-semibold text-red-500 uppercase tracking-widest mb-2 flex items-center gap-1">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3"/></svg>
                Concerns
              </p>
              <ul class="space-y-2">
                <li v-for="c in aiResult.concerns" :key="c" class="text-xs text-slate-600 leading-snug">
                  <div class="flex items-start gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-red-400 mt-1.5 shrink-0"/>
                    <span class="flex-1">{{ c }}</span>
                  </div>
                  <JiraButton v-if="selectedProjectData?.jiraEnabled"
                    :text="c" type="Concern"
                    :issueUrl="selectedProjectData.jiraIssueUrl"
                    :title="`[MetSci] Concern — ${comparison?.from?.title} → ${comparison?.to?.title}`"/>
                </li>
              </ul>
            </div>

            <!-- Recommendations -->
            <div v-if="aiResult.recommendations?.length" class="mt-4">
              <p class="text-[10px] font-semibold text-indigo-500 uppercase tracking-widest mb-2 flex items-center gap-1">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.25 8.25L21 12m0 0l-3.75 3.75M21 12H3"/></svg>
                Recommendations
              </p>
              <ul class="space-y-2">
                <li v-for="r in aiResult.recommendations" :key="r" class="text-xs text-slate-600 leading-snug">
                  <div class="flex items-start gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 mt-1.5 shrink-0"/>
                    <span class="flex-1">{{ r }}</span>
                  </div>
                  <JiraButton v-if="selectedProjectData?.jiraEnabled"
                    :text="r" type="Recommendation"
                    :issueUrl="selectedProjectData.jiraIssueUrl"
                    :title="`[MetSci] Recommendation — ${comparison?.from?.title} → ${comparison?.to?.title}`"/>
                </li>
              </ul>
            </div>
          </div>

          <!-- Email section -->
          <div class="border-t border-slate-100 pt-4 space-y-3">
            <p class="text-xs font-semibold text-slate-500">Send by email</p>
            <div class="flex gap-2">
              <input v-model="emailTo" type="email" placeholder="recipient@example.com"
                     class="form-input flex-1 text-sm"/>
              <button @click="sendEmail" :disabled="emailSending || !emailTo"
                      class="flex items-center gap-1.5 px-3 py-2 bg-slate-800 text-white text-xs font-medium rounded-lg hover:bg-slate-700 transition-colors disabled:opacity-50 shrink-0">
                <svg v-if="emailSending" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
                <svg v-else class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>
                </svg>
                {{ emailSending ? '…' : 'Send' }}
              </button>
            </div>
            <p v-if="emailStatus" class="text-xs" :class="emailStatus.ok ? 'text-emerald-600' : 'text-red-500'">
              {{ emailStatus.message }}
            </p>
          </div>
        </div>

      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, computed, watch, watchEffect } from 'vue'

// ── Inline Jira button component ─────────────────────────────────────────────
const JiraButton = {
  props: { text: String, type: String, issueUrl: String, title: String },
  setup(props) {
    const state = ref('idle') // idle | loading | done | error
    const issueKey = ref('')
    const issueUrl = ref('')
    const errMsg   = ref('')

    async function create() {
      state.value = 'loading'
      try {
        const res  = await fetch(props.issueUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          body: JSON.stringify({ title: props.title, description: props.text, sourceUrl: window.location.href }),
        })
        const data = await res.json()
        if (data.ok) {
          issueKey.value = data.key
          issueUrl.value = data.url
          state.value    = 'done'
        } else {
          errMsg.value = data.message || 'Error'
          state.value  = 'error'
          setTimeout(() => { state.value = 'idle' }, 4000)
        }
      } catch (_) {
        state.value = 'idle'
      }
    }
    return { state, issueKey, issueUrl, errMsg, create }
  },
  template: `
    <div class="mt-1 ml-3.5">
      <a v-if="state === 'done'" :href="issueUrl" target="_blank"
         class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-600 border border-emerald-200 px-1.5 py-0.5 rounded hover:border-emerald-400 transition-colors">
        {{ issueKey }} ↗
      </a>
      <button v-else @click="create" :disabled="state === 'loading'"
              class="inline-flex items-center gap-1 text-[10px] font-semibold border px-1.5 py-0.5 rounded transition-colors disabled:opacity-50"
              :class="state === 'error' ? 'text-red-500 border-red-200' : 'text-blue-600 border-blue-200 hover:border-blue-400'">
        <svg v-if="state === 'loading'" class="w-2.5 h-2.5 animate-spin" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
        </svg>
        {{ state === 'loading' ? '' : state === 'error' ? errMsg : '→ Jira' }}
      </button>
    </div>
  `,
}

const props = defineProps({
  projects:       { type: Array, default: () => [] },
  checkpointsUrl: String,
  dataUrl:        String,
  analyzeUrl:     String,
  sendEmailUrl:   String,
})

const selectedProjectId   = ref('')
const selectedProjectData = computed(() => props.projects.find(p => p.id === Number(selectedProjectId.value)) ?? null)
const checkpoints         = ref([])
const fromId             = ref('')
const toId               = ref('')
const comparison         = ref(null)
const loadingCheckpoints = ref(false)
const loadingData        = ref(false)

const aiPanelOpen = ref(false)
const aiMetricIds = ref([])
const aiLoading   = ref(false)
const aiResult    = ref(null)
const aiError     = ref('')

const emailTo     = ref('')
const emailSending = ref(false)
const emailStatus = ref(null)

async function onProjectChange() {
  fromId.value = ''; toId.value = ''; comparison.value = null
  checkpoints.value = []; aiResult.value = null; aiPanelOpen.value = false
  if (!selectedProjectId.value) return
  loadingCheckpoints.value = true
  try {
    const res = await fetch(`${props.checkpointsUrl}?id=${selectedProjectId.value}`, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
    checkpoints.value = await res.json()
  } finally {
    loadingCheckpoints.value = false
  }
}

const fromTimestamp  = computed(() => checkpoints.value.find(c => c.id === fromId.value)?.timestamp ?? null)
const toTimestamp    = computed(() => checkpoints.value.find(c => c.id === toId.value)?.timestamp   ?? null)
const checkpointsForA = computed(() =>
  toTimestamp.value ? checkpoints.value.filter(c => c.timestamp < toTimestamp.value) : checkpoints.value)
const checkpointsForB = computed(() =>
  fromTimestamp.value ? checkpoints.value.filter(c => c.timestamp > fromTimestamp.value) : checkpoints.value)

watchEffect(() => { if (fromId.value && toTimestamp.value && fromTimestamp.value >= toTimestamp.value) fromId.value = '' })
watchEffect(() => { if (toId.value && fromTimestamp.value && toTimestamp.value <= fromTimestamp.value) toId.value = '' })

watch([fromId, toId], async ([fv, tv]) => {
  comparison.value = null; aiResult.value = null
  if (!fv || !tv) return
  loadingData.value = true
  try {
    const res  = await fetch(`${props.dataUrl}?project=${selectedProjectId.value}&from=${fv}&to=${tv}`, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
    const data = await res.json()
    if (!data.error) {
      comparison.value = data
      // Pre-select all metrics for AI
      aiMetricIds.value = allComparedMetrics.value.map(m => m.id)
    }
  } finally {
    loadingData.value = false
  }
})

const allComparedMetrics = computed(() => {
  if (!comparison.value) return []
  return comparison.value.groups.flatMap(g =>
    g.metrics.map(m => ({ id: m._id ?? `${m.name}`, name: m.name, unit: m.unit }))
  )
})

// Build a stable ID for each metric from its name (backend doesn't return IDs in compare data)
const metricIdMap = computed(() => {
  if (!comparison.value) return {}
  const map = {}
  let i = 1
  comparison.value.groups.forEach(g => g.metrics.forEach(m => { map[m.name] = i++; m._id = map[m.name] }))
  return map
})

const summary = computed(() => {
  if (!comparison.value) return { up: 0, down: 0, flat: 0, missing: 0 }
  let up = 0, down = 0, flat = 0, missing = 0
  for (const g of comparison.value.groups) {
    for (const m of g.metrics) {
      if (m.delta === null) missing++
      else if (m.delta > 0) up++
      else if (m.delta < 0) down++
      else flat++
    }
  }
  return { up, down, flat, missing }
})

async function runAnalysis() {
  aiResult.value = null; aiError.value = ''
  aiLoading.value = true

  // Build metric deltas for selected metric names
  const selectedNames = new Set(
    allComparedMetrics.value.filter(m => aiMetricIds.value.includes(m.id)).map(m => m.name)
  )
  const deltas = []
  comparison.value.groups.forEach(g => g.metrics.forEach(m => {
    if (selectedNames.has(m.name)) deltas.push(m)
  }))

  try {
    const res  = await fetch(props.analyzeUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({
        projectId: selectedProjectId.value,
        fromId:    fromId.value,
        toId:      toId.value,
        metricIds: deltas.map(m => m.name), // pass names; backend matches by name in deltasList
      }),
    })
    const data = await res.json()
    if (data.ok) aiResult.value = data.result
    else aiError.value = data.error ?? 'Analysis failed.'
  } catch (e) {
    aiError.value = e.message
  } finally {
    aiLoading.value = false
  }
}

async function sendEmail() {
  if (!aiResult.value || !emailTo.value) return
  emailSending.value = true; emailStatus.value = null

  // Collect metrics for selected names
  const selectedNames = new Set(
    allComparedMetrics.value.filter(m => aiMetricIds.value.includes(m.id)).map(m => m.name)
  )
  const metrics = []
  comparison.value.groups.forEach(g => g.metrics.forEach(m => {
    if (selectedNames.has(m.name)) metrics.push(m)
  }))

  try {
    const res  = await fetch(props.sendEmailUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({
        projectId: selectedProjectId.value,
        fromId:    fromId.value,
        toId:      toId.value,
        email:     emailTo.value,
        analysis:  aiResult.value,
        metrics,
      }),
    })
    emailStatus.value = await res.json()
  } catch {
    emailStatus.value = { ok: false, message: 'Network error.' }
  } finally {
    emailSending.value = false
  }
}

function formatValue(v) {
  if (v === null || v === undefined) return '—'
  const n = Number(v)
  if (Number.isInteger(n)) return n.toString()
  return parseFloat(n.toPrecision(6)).toString()
}
</script>
