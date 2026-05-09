<template>
  <div class="relative">
    <input
      :value="modelValue"
      @input="onInput"
      @focus="open = true"
      @blur="onBlur"
      type="text"
      placeholder="Unit (optional)"
      class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-md outline-none focus:border-indigo-400 bg-white font-mono"
    >
    <div v-if="open && filtered.length > 0"
         class="absolute top-full left-0 right-0 z-20 bg-white border border-slate-200 rounded-md shadow-lg mt-0.5 max-h-44 overflow-y-auto">
      <button
        v-for="u in filtered" :key="u.id"
        @mousedown.prevent="pick(u)"
        class="w-full text-left px-2.5 py-1.5 text-xs hover:bg-indigo-50 flex items-center gap-2"
      >
        <code class="font-mono font-semibold text-slate-700">{{ u.name }}</code>
        <span v-if="u.description" class="text-slate-400 truncate">{{ u.description }}</span>
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  modelValue: { type: String, default: '' },
  units: { type: Array, default: () => [] },
})
const emit = defineEmits(['update:modelValue'])

const open = ref(false)

const filtered = computed(() => {
  const q = (props.modelValue || '').toLowerCase()
  return props.units.filter(u =>
    q === '' || u.name.toLowerCase().includes(q) || (u.description || '').toLowerCase().includes(q)
  )
})

function onInput(e) {
  emit('update:modelValue', e.target.value)
  open.value = true
}

function onBlur() {
  setTimeout(() => { open.value = false }, 150)
}

function pick(u) {
  emit('update:modelValue', u.name)
  open.value = false
}
</script>
