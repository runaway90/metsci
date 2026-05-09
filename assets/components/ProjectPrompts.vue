<template>
  <div class="p-6 space-y-8">
    <!-- Per-value prompt -->
    <div>
      <div class="flex items-center justify-between mb-3">
        <div>
          <h3 class="text-sm font-semibold text-slate-800">Per-value analysis prompt</h3>
          <p class="text-xs text-slate-400 mt-0.5">
            Run once per value at each checkpoint. Must return JSON with keys:
            <code class="text-indigo-600">trend_analysis</code>,
            <code class="text-indigo-600">future_outlook</code>,
            <code class="text-indigo-600">metric_quality</code>.
          </p>
        </div>
        <div class="flex items-center gap-2 shrink-0 ml-4">
          <span v-if="isPerValueCustom" class="text-[10px] px-2 py-0.5 bg-amber-50 text-amber-600 border border-amber-200 rounded font-semibold">
            Custom
          </span>
          <span v-else class="text-[10px] px-2 py-0.5 bg-slate-100 text-slate-400 rounded font-semibold">
            Default
          </span>
          <button v-if="isPerValueCustom" @click="resetPerValue"
                  class="text-xs text-slate-400 hover:text-red-500 transition-colors">
            Reset to default
          </button>
        </div>
      </div>

      <!-- Variable chips -->
      <div class="flex flex-wrap gap-1.5 mb-2">
        <span class="text-[10px] text-slate-400 self-center mr-1">Insert:</span>
        <button v-for="v in PER_VALUE_VARS" :key="v.tag"
                @click="insert('perValue', v.tag)"
                class="px-2 py-0.5 text-[11px] font-mono bg-indigo-50 text-indigo-600 rounded hover:bg-indigo-100 transition-colors border border-indigo-100"
                :title="v.desc">
          {{ v.tag }}
        </button>
      </div>

      <textarea
        ref="perValueRef"
        v-model="perValuePrompt"
        rows="16"
        spellcheck="false"
        class="w-full px-3 py-2.5 text-xs font-mono border border-slate-200 rounded-lg outline-none focus:border-indigo-400 resize-y leading-relaxed text-slate-700 bg-slate-50 focus:bg-white transition-colors"
      ></textarea>
    </div>

    <!-- Cross-cutting prompt -->
    <div>
      <div class="flex items-center justify-between mb-3">
        <div>
          <h3 class="text-sm font-semibold text-slate-800">Cross-cutting analysis prompt</h3>
          <p class="text-xs text-slate-400 mt-0.5">
            Run once per checkpoint across all values. Must return JSON with keys:
            <code class="text-indigo-600">contradictions</code>,
            <code class="text-indigo-600">scientific_value</code>,
            <code class="text-indigo-600">practical_value</code>,
            <code class="text-indigo-600">team_collaboration</code>,
            <code class="text-indigo-600">pm_satisfaction</code>.
          </p>
        </div>
        <div class="flex items-center gap-2 shrink-0 ml-4">
          <span v-if="isCrossCustom" class="text-[10px] px-2 py-0.5 bg-amber-50 text-amber-600 border border-amber-200 rounded font-semibold">
            Custom
          </span>
          <span v-else class="text-[10px] px-2 py-0.5 bg-slate-100 text-slate-400 rounded font-semibold">
            Default
          </span>
          <button v-if="isCrossCustom" @click="resetCross"
                  class="text-xs text-slate-400 hover:text-red-500 transition-colors">
            Reset to default
          </button>
        </div>
      </div>

      <div class="flex flex-wrap gap-1.5 mb-2">
        <span class="text-[10px] text-slate-400 self-center mr-1">Insert:</span>
        <button v-for="v in CROSS_VARS" :key="v.tag"
                @click="insert('cross', v.tag)"
                class="px-2 py-0.5 text-[11px] font-mono bg-indigo-50 text-indigo-600 rounded hover:bg-indigo-100 transition-colors border border-indigo-100"
                :title="v.desc">
          {{ v.tag }}
        </button>
      </div>

      <textarea
        ref="crossRef"
        v-model="crossPrompt"
        rows="18"
        spellcheck="false"
        class="w-full px-3 py-2.5 text-xs font-mono border border-slate-200 rounded-lg outline-none focus:border-indigo-400 resize-y leading-relaxed text-slate-700 bg-slate-50 focus:bg-white transition-colors"
      ></textarea>
    </div>

    <!-- Save bar -->
    <div class="flex items-center gap-3 pt-2 border-t border-slate-100">
      <button @click="save" :disabled="saving"
              class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors disabled:opacity-50 font-medium">
        {{ saving ? 'Saving…' : 'Save prompts' }}
      </button>
      <span v-if="saved" class="text-sm text-emerald-600 flex items-center gap-1.5">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        Saved
      </span>
      <p class="text-xs text-slate-400 ml-auto">
        Custom prompts override the system defaults for this project only.
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  projectId:          Number,
  perValuePrompt:     { type: String, default: null },
  crossCuttingPrompt: { type: String, default: null },
  defaultPerValue:    String,
  defaultCross:       String,
})

const PER_VALUE_VARS = [
  { tag: '{{CHARTER}}',           desc: 'Project charter text' },
  { tag: '{{VALUE_NAME}}',        desc: 'Name of the value being analyzed' },
  { tag: '{{VALUE_DESCRIPTION}}', desc: 'Description of the value' },
  { tag: '{{METRIC_HISTORY}}',    desc: 'Metric values across all checkpoints' },
  { tag: '{{DATE}}',              desc: 'Current checkpoint date' },
  { tag: '{{NOTES}}',             desc: 'Current checkpoint notes' },
]

const CROSS_VARS = [
  { tag: '{{CHARTER}}',     desc: 'Project charter text' },
  { tag: '{{ALL_METRICS}}', desc: 'All metrics across all values and checkpoints' },
  { tag: '{{DATE}}',        desc: 'Current checkpoint date' },
  { tag: '{{NOTES}}',       desc: 'Current checkpoint notes' },
]

const perValueRef = ref(null)
const crossRef    = ref(null)

const perValuePrompt = ref(props.perValuePrompt ?? props.defaultPerValue)
const crossPrompt    = ref(props.crossCuttingPrompt ?? props.defaultCross)

const isPerValueCustom = computed(() => perValuePrompt.value !== props.defaultPerValue)
const isCrossCustom    = computed(() => crossPrompt.value !== props.defaultCross)

const saving = ref(false)
const saved  = ref(false)

function resetPerValue() { perValuePrompt.value = props.defaultPerValue }
function resetCross()    { crossPrompt.value    = props.defaultCross }

function insert(field, tag) {
  const el = field === 'perValue' ? perValueRef.value : crossRef.value
  const model = field === 'perValue' ? perValuePrompt : crossPrompt
  if (!el) { model.value += tag; return }

  const start = el.selectionStart
  const end   = el.selectionEnd
  model.value = model.value.slice(0, start) + tag + model.value.slice(end)

  // Restore cursor after inserted tag
  setTimeout(() => {
    el.focus()
    el.setSelectionRange(start + tag.length, start + tag.length)
  }, 0)
}

async function save() {
  saving.value = true
  saved.value  = false
  try {
    await fetch(`/projects/${props.projectId}/prompts`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({
        perValuePrompt:    isPerValueCustom.value ? perValuePrompt.value : '',
        crossCuttingPrompt: isCrossCustom.value   ? crossPrompt.value    : '',
      }),
    })
    saved.value = true
    setTimeout(() => { saved.value = false }, 3000)
  } finally {
    saving.value = false
  }
}
</script>
