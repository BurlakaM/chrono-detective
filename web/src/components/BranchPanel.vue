<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { Branch, Evidence, Intervention, Location, Observation, Person } from '../api/types'
import { compareTimelines } from '../lib/compare'

const props = defineProps<{
  branches: Branch[]
  branchesLeft: number
  activeId: string | null
  people: Person[]
  locations: Location[]
  hours: string[]
  start: string
  crimeTime: string
  victimId: string
  defaultLocation: string | null
  defaultHour: string | null
  main: Evidence
  evidenceOf: Record<string, Evidence>
  busy: boolean
}>()

const emit = defineEmits<{ intervene: [Intervention]; show: [id: string | null] }>()

const personId = ref('')
const locationId = ref('')
const hour = ref('')
const minute = ref('15')

const candidates = computed(() => props.people.filter((p) => p.id !== props.victimId))
const MINUTES = ['00', '15', '30', '45']
/** Після злочину втручатися пізно. */
const selectableHours = computed(() => props.hours.filter((h) => h <= props.crimeTime))
const time = computed(() => `${hour.value.slice(0, 2)}:${minute.value}`)
const valid = computed(
  () => personId.value !== '' && locationId.value !== '' && hour.value !== '' && time.value > props.start && time.value <= props.crimeTime,
)

watch(
  () => [props.defaultLocation, props.defaultHour],
  ([place, h]) => {
    if (place && locationId.value === '') locationId.value = place
    if (h && hour.value === '') hour.value = h
  },
  { immediate: true },
)

const name = (id: string): string => props.people.find((p) => p.id === id)?.name.split(',')[0] ?? id
const place = (id: string): string => props.locations.find((l) => l.id === id)?.name ?? id
const label = (b: Branch, index: number): string => `Branch ${index + 1}: ${name(b.personId)} → ${place(b.locationId)}, ${b.time}`
const activeBranch = computed(() => props.branches.find((b) => b.id === props.activeId) ?? null)
const differences = computed(() => {
  const id = props.activeId
  return id === null ? [] : compareTimelines(props.main, props.evidenceOf[id] ?? { inspections: [], observations: [] })
})

const line = (o: Observation): string => `${o.time} ${name(o.personId)}${o.activity ? `: ${o.activity}` : ''}`

function submit(): void {
  if (!valid.value) return
  emit('intervene', { personId: personId.value, locationId: locationId.value, time: time.value })
}
</script>

<template>
  <div class="branches">
    <p class="intro">
      Change the past: send a person to another place at a chosen moment. The world will live through an alternative day,
      and the main timeline will not change. Branches left: <strong>{{ branchesLeft }}</strong>.
    </p>

    <form v-if="branchesLeft > 0" class="form" @submit.prevent="submit">
      <label>Who
        <select v-model="personId" required>
          <option value="" disabled>choose</option>
          <option v-for="p in candidates" :key="p.id" :value="p.id">{{ p.name }}</option>
        </select>
      </label>
      <label>Where
        <select v-model="locationId" required>
          <option value="" disabled>choose</option>
          <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.name }}</option>
        </select>
      </label>
      <label>When
        <span class="when">
          <select v-model="hour" aria-label="Hour" required>
            <option value="" disabled>hour</option>
            <option v-for="h in selectableHours" :key="h" :value="h">{{ h.slice(0, 2) }}</option>
          </select>
          <select v-model="minute" aria-label="Minutes">
            <option v-for="m in MINUTES" :key="m" :value="m">:{{ m }}</option>
          </select>
        </span>
      </label>
      <button class="primary" type="submit" :disabled="!valid || busy">Create a branch at {{ valid ? time : '…' }}</button>
      <small v-if="hour !== '' && !valid && personId !== ''">The moment must be after {{ start }} and no later than the crime ({{ crimeTime }}).</small>
    </form>

    <div class="list" role="list">
      <button :class="{ on: activeId === null }" @click="emit('show', null)">Main timeline</button>
      <button
        v-for="(b, i) in branches"
        :key="b.id"
        :class="{ on: activeId === b.id }"
        :disabled="!b.ready"
        @click="emit('show', b.id)"
      >
        {{ label(b, i) }}<em v-if="!b.ready"> · the world is computing…</em>
      </button>
    </div>

    <section v-if="activeBranch" class="compare">
      <h4>How the branch differs from the main timeline</h4>
      <p v-if="differences.length === 0" class="empty">
        No differences yet. Inspect the same places and hours in both timelines: switch the timeline above and inspect.
      </p>
      <article v-for="d in differences" :key="`${d.locationId}-${d.hour}`">
        <h5>{{ place(d.locationId) }}, {{ d.hour }}</h5>
        <p v-if="d.missing" class="empty">
          This hour has not been inspected {{ d.missing === 'main' ? 'in the main timeline' : 'in the branch' }} yet.
        </p>
        <div v-else class="cols">
          <ul class="main">
            <li class="head">Main</li>
            <li v-for="o in d.onlyMain" :key="line(o)" class="gone">{{ line(o) }}</li>
            <li v-if="d.onlyMain.length === 0" class="none">nothing notable</li>
          </ul>
          <ul class="alt">
            <li class="head">Branch</li>
            <li v-for="o in d.onlyBranch" :key="line(o)" class="new">{{ line(o) }}</li>
            <li v-if="d.onlyBranch.length === 0" class="none">nothing notable</li>
          </ul>
        </div>
      </article>
    </section>
  </div>
</template>

<style scoped>
.branches {
  display: grid;
  gap: 12px;
}
.intro {
  margin: 0;
  color: var(--muted);
  font-size: 0.9rem;
}
.form {
  display: grid;
  gap: 8px;
  background: var(--panel-2);
  padding: 12px;
  border-radius: 10px;
}
label {
  display: grid;
  gap: 4px;
  font-size: 0.85rem;
  color: var(--muted);
}
.when {
  display: flex;
  gap: 6px;
}
select {
  background: var(--bg);
  color: var(--text);
  border: 1px solid var(--line);
  border-radius: 8px;
  padding: 8px;
  font: inherit;
}
small {
  color: var(--danger);
}
.list {
  display: grid;
  gap: 6px;
}
.list button {
  text-align: left;
  background: var(--panel-2);
  color: var(--text);
  border: 1px solid var(--line);
  border-radius: 8px;
  padding: 8px 12px;
}
.list button.on {
  border-color: var(--accent);
  background: var(--accent-dim);
}
.list em {
  color: var(--muted);
}
.compare {
  display: grid;
  gap: 8px;
}
h4,
h5 {
  margin: 0;
}
.cols {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
}
ul {
  list-style: none;
  margin: 0;
  padding: 8px;
  border-radius: 8px;
  background: var(--bg);
  display: grid;
  gap: 4px;
  font-size: 0.85rem;
}
.head {
  color: var(--muted);
  font-size: 0.75rem;
  text-transform: uppercase;
}
.gone {
  color: var(--danger);
  text-decoration: line-through;
}
.new {
  color: var(--ok);
}
.none,
.empty {
  color: var(--muted);
  margin: 0;
}
</style>
