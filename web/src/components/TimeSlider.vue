<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  hours: string[]
  modelValue: string | null
  crimeTime: string
  /** Hours already inspected at the selected place. */
  inspected: string[]
}>()

const emit = defineEmits<{ 'update:modelValue': [hour: string] }>()

const index = computed(() => Math.max(0, props.hours.indexOf(props.modelValue ?? '')))
const crimeHour = computed(() => `${props.crimeTime.slice(0, 2)}:00`)

function onInput(event: Event): void {
  const hour = props.hours[Number((event.target as HTMLInputElement).value)]
  if (hour !== undefined) emit('update:modelValue', hour)
}
</script>

<template>
  <div class="slider">
    <div class="current" aria-live="polite">{{ modelValue ?? '—' }}</div>
    <input
      type="range"
      min="0"
      :max="Math.max(hours.length - 1, 0)"
      :value="index"
      aria-label="Hour of the day"
      @input="onInput"
    />
    <div class="ticks" aria-hidden="true">
      <span
        v-for="h in hours"
        :key="h"
        class="tick"
        :class="{ done: inspected.includes(h), crime: h === crimeHour, now: h === modelValue }"
      >
        {{ h.slice(0, 2) }}
      </span>
    </div>
    <p class="legend">
      <span class="dot done" /> inspected at this place · <span class="dot crime" /> hour of the crime
    </p>
  </div>
</template>

<style scoped>
.slider {
  display: grid;
  gap: 6px;
}
.current {
  font-size: 2rem;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  color: var(--accent);
}
input[type='range'] {
  width: 100%;
  accent-color: var(--accent);
}
.ticks {
  display: flex;
  justify-content: space-between;
  font-size: 0.7rem;
  color: var(--muted);
}
.tick {
  flex: 1;
  text-align: center;
  padding: 2px 0;
  border-bottom: 3px solid transparent;
}
.tick.done {
  border-color: var(--ok);
}
.tick.crime {
  color: var(--danger);
  font-weight: 700;
}
.tick.now {
  color: var(--text);
  font-weight: 700;
}
.legend {
  margin: 0;
  font-size: 0.75rem;
  color: var(--muted);
}
.dot {
  display: inline-block;
  width: 10px;
  height: 3px;
  vertical-align: middle;
}
.dot.done {
  background: var(--ok);
}
.dot.crime {
  background: var(--danger);
  height: 8px;
  width: 8px;
  border-radius: 50%;
}
</style>
