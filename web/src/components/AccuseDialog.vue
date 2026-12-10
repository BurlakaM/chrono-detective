<script setup lang="ts">
import { ref } from 'vue'
import type { Person } from '../api/types'

defineProps<{ suspects: Person[]; busy: boolean }>()
defineEmits<{ accuse: [id: string]; cancel: [] }>()

const chosen = ref<string | null>(null)
</script>

<template>
  <div class="backdrop" role="dialog" aria-modal="true" aria-label="Accusation" @keydown.esc="$emit('cancel')">
    <div class="dialog">
      <h3>Who is the killer?</h3>
      <p class="warn">You can accuse only once. After that the case is closed.</p>
      <div class="options">
        <label v-for="p in suspects" :key="p.id" :class="{ on: chosen === p.id }">
          <input v-model="chosen" type="radio" name="suspect" :value="p.id" />
          {{ p.name }}
        </label>
      </div>
      <div class="actions">
        <button class="ghost" :disabled="busy" @click="$emit('cancel')">Let me think</button>
        <button class="danger" :disabled="chosen === null || busy" @click="chosen && $emit('accuse', chosen)">
          Accuse
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.backdrop {
  position: fixed;
  inset: 0;
  background: rgb(0 0 0 / 0.7);
  display: grid;
  place-items: center;
  z-index: 10;
}
.dialog {
  background: var(--panel);
  border: 1px solid var(--line);
  border-radius: 14px;
  padding: 24px;
  width: min(420px, 92vw);
  display: grid;
  gap: 14px;
}
h3 {
  margin: 0;
}
.warn {
  margin: 0;
  color: var(--danger);
}
.options {
  display: grid;
  gap: 6px;
}
label {
  display: flex;
  gap: 10px;
  align-items: center;
  padding: 8px 12px;
  border: 1px solid var(--line);
  border-radius: 8px;
  cursor: pointer;
}
label.on {
  border-color: var(--danger);
  background: rgb(220 60 60 / 0.12);
}
.actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}
</style>
