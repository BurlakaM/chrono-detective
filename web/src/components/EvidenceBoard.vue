<script setup lang="ts">
import { computed } from 'vue'
import type { Location, Observation, Person } from '../api/types'
import type { PinnedFact } from '../state/game'

const props = defineProps<{
  observations: Observation[]
  pinned: PinnedFact[]
  people: Person[]
  locations: Location[]
  trace: string | null
}>()

const place = (id: string): string => props.locations.find((l) => l.id === id)?.name ?? id

/** For each person: where they were seen and what they told. */
const columns = computed(() =>
  props.people
    .map((person) => ({
      person,
      seen: props.observations.filter((o) => o.personId === person.id),
      said: props.pinned.filter((f) => f.personId === person.id),
    }))
    .filter((c) => c.seen.length > 0 || c.said.length > 0),
)
</script>

<template>
  <div class="board">
    <section v-if="trace" class="trace">
      <h4>Clue at the crime scene</h4>
      <p>{{ trace }}</p>
    </section>

    <p v-if="columns.length === 0" class="empty">
      The board is empty. Inspect places at different hours and question witnesses: everything you find will appear here.
    </p>

    <section v-for="c in columns" :key="c.person.id" class="card">
      <h4>{{ c.person.name }}</h4>
      <ul>
        <li v-for="o in c.seen" :key="`${o.time}-${o.locationId}`">
          <time>{{ o.time }}</time> {{ place(o.locationId) }}<span v-if="o.activity">: {{ o.activity }}</span>
        </li>
        <li v-for="f in c.said" :key="f.id" class="said">
          <time>{{ f.time }}</time> <em>according to a witness:</em> {{ place(f.locationId) }}: {{ f.summary }}
        </li>
      </ul>
    </section>
  </div>
</template>

<style scoped>
.board {
  display: grid;
  gap: 10px;
}
.card,
.trace {
  background: var(--panel-2);
  border-radius: 10px;
  padding: 10px 12px;
}
.trace {
  border-left: 4px solid var(--danger);
}
h4 {
  margin: 0 0 6px;
}
p {
  margin: 0;
}
ul {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 4px;
  font-size: 0.9rem;
}
time {
  color: var(--accent);
  font-variant-numeric: tabular-nums;
  margin-right: 4px;
}
.said {
  color: var(--muted);
}
.empty {
  color: var(--muted);
}
</style>
