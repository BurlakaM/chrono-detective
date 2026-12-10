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
/** Too late to intervene after the crime. */
const selectableHours = computed(() => props.hours.filter((h) => h <= props.crimeTime))
const time = computed(() => `${hour.value.slice(0, 2)}:${minute.value}`)
const allowed = (moment: string): boolean => moment > props.start && moment <= props.crimeTime
/** Minutes that fall out of range with the chosen hour are disabled. */
const minuteAllowed = (m: string): boolean => hour.value === '' || allowed(`${hour.value.slice(0, 2)}:${m}`)
const valid = computed(() => personId.value !== '' && locationId.value !== '' && hour.value !== '' && allowed(time.value))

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
      <fieldset>
        <legend>Who</legend>
        <div class="chips">
          <label v-for="p in candidates" :key="p.id" class="chip">
            <input v-model="personId" type="radio" name="branch-person" :value="p.id" />
            <span>{{ p.name }}</span>
          </label>
        </div>
      </fieldset>
      <fieldset>
        <legend>Where</legend>
        <div class="chips">
          <label v-for="l in locations" :key="l.id" class="chip">
            <input v-model="locationId" type="radio" name="branch-location" :value="l.id" />
            <span>{{ l.name }}</span>
          </label>
        </div>
      </fieldset>
      <fieldset>
        <legend>When</legend>
        <div class="chips hours">
          <label v-for="h in selectableHours" :key="h" class="chip">
            <input v-model="hour" type="radio" name="branch-hour" :value="h" />
            <span>{{ h.slice(0, 2) }}</span>
          </label>
        </div>
        <div class="chips minutes">
          <label v-for="m in MINUTES" :key="m" class="chip">
            <input v-model="minute" type="radio" name="branch-minute" :value="m" :disabled="!minuteAllowed(m)" />
            <span>:{{ m }}</span>
          </label>
        </div>
      </fieldset>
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
  gap: 14px;
  background: var(--panel-2);
  padding: 12px;
  border-radius: 10px;
}
fieldset {
  border: 0;
  margin: 0;
  padding: 0;
  min-width: 0;
  display: grid;
  gap: 6px;
}
legend {
  padding: 0;
  margin-bottom: 6px;
  font-size: 0.75rem;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--muted);
}
.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.chips.hours {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(44px, 1fr));
}
.chip {
  position: relative;
  cursor: pointer;
}
/* The radio button stays for keyboards and screen readers, but is not visible. */
.chip input {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}
.chip span {
  display: block;
  text-align: center;
  padding: 6px 12px;
  border-radius: 999px;
  border: 1px solid var(--line);
  background: var(--bg);
  font-size: 0.875rem;
  transition: border-color 0.15s, background-color 0.15s;
}
.hours .chip span {
  padding: 6px 0;
  border-radius: 8px;
  font-variant-numeric: tabular-nums;
}
.chip:hover span {
  border-color: var(--muted);
}
.chip input:checked + span {
  border-color: var(--accent);
  background: var(--accent-dim);
  color: var(--accent);
}
.chip input:focus-visible + span {
  outline: 2px solid var(--accent);
  outline-offset: 2px;
}
.chip input:disabled + span {
  opacity: 0.35;
  cursor: not-allowed;
  border-color: var(--line);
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
