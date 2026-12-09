<script setup lang="ts">
import type { Observation, Person } from '../api/types'

defineProps<{ observations: Observation[]; people: Person[] }>()

const nameOf = (people: Person[], id: string): string => people.find((p) => p.id === id)?.name ?? id
</script>

<template>
  <ul v-if="observations.length > 0" class="list">
    <li v-for="o in observations" :key="`${o.time}-${o.personId}`">
      <time>{{ o.time }}</time>
      <strong>{{ nameOf(people, o.personId) }}</strong>
      <span>{{ o.activity ?? 'прийшов(ла) сюди' }}</span>
    </li>
  </ul>
  <p v-else class="empty">Тут нікого не помічено. Спробуйте іншу годину чи місце.</p>
</template>

<style scoped>
.list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 6px;
}
li {
  display: grid;
  grid-template-columns: 3.2rem 1fr;
  gap: 2px 10px;
  padding: 8px 10px;
  background: var(--panel-2);
  border-radius: 8px;
}
time {
  color: var(--accent);
  font-variant-numeric: tabular-nums;
  grid-row: span 2;
}
span {
  color: var(--muted);
  font-size: 0.9rem;
}
.empty {
  color: var(--muted);
  margin: 0;
}
</style>
