<script setup lang="ts">
import { computed } from 'vue'
import type { Location } from '../api/types'
import { layoutLocations } from '../lib/layout'

const props = defineProps<{
  locations: Location[]
  crimeLocationId: string
  selected: string | null
  /** How many observations the place already has for the selected hour. */
  counts: Record<string, number>
}>()

defineEmits<{ select: [id: string] }>()

const points = computed(() => layoutLocations(props.locations.map((l) => l.id)))
const center = computed(() => points.value.square ?? { x: 300, y: 190 })
</script>

<template>
  <svg class="map" viewBox="0 0 600 380" role="img" aria-label="Town map">
    <g class="roads">
      <line
        v-for="l in locations"
        :key="l.id"
        :x1="center.x"
        :y1="center.y"
        :x2="points[l.id]?.x"
        :y2="points[l.id]?.y"
      />
    </g>
    <g
      v-for="l in locations"
      :key="l.id"
      class="spot"
      :class="{ selected: selected === l.id, crime: crimeLocationId === l.id }"
      tabindex="0"
      role="button"
      :aria-label="l.name"
      :aria-pressed="selected === l.id"
      :transform="`translate(${points[l.id]?.x} ${points[l.id]?.y})`"
      @click="$emit('select', l.id)"
      @keydown.enter.prevent="$emit('select', l.id)"
      @keydown.space.prevent="$emit('select', l.id)"
    >
      <circle r="30" />
      <text class="name" y="52" text-anchor="middle">{{ l.name }}</text>
      <g v-if="counts[l.id]" class="badge" transform="translate(22 -22)">
        <circle r="12" />
        <text y="4" text-anchor="middle">{{ counts[l.id] }}</text>
      </g>
      <text v-if="crimeLocationId === l.id" class="tape" y="5" text-anchor="middle">✕</text>
    </g>
  </svg>
</template>

<style scoped>
.map {
  width: 100%;
  height: auto;
  display: block;
}
.roads line {
  stroke: var(--line);
  stroke-width: 6;
  stroke-linecap: round;
}
.spot {
  cursor: pointer;
  outline: none;
}
.spot circle {
  fill: var(--panel-2);
  stroke: var(--line);
  stroke-width: 3;
  transition: all 0.15s;
}
.spot:hover circle,
.spot:focus-visible circle {
  stroke: var(--accent);
}
.spot.selected circle {
  fill: var(--accent-dim);
  stroke: var(--accent);
  stroke-width: 4;
}
.spot.crime circle {
  stroke: var(--danger);
  stroke-dasharray: 6 4;
}
.name {
  fill: var(--text);
  font-size: 15px;
}
.tape {
  fill: var(--danger);
  font-size: 22px;
  font-weight: 700;
}
.badge circle {
  fill: var(--accent);
  stroke: var(--bg);
  stroke-width: 2;
}
.badge text {
  fill: var(--bg);
  font-size: 13px;
  font-weight: 700;
}
</style>
