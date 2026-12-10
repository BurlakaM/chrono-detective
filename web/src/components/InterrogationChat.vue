<script setup lang="ts">
import { nextTick, ref, watch } from 'vue'
import type { Person } from '../api/types'
import type { ChatMessage } from '../state/game'

const props = defineProps<{
  witnesses: Person[]
  selected: string | null
  messages: ChatMessage[]
  thinking: boolean
  disabled: boolean
}>()

const emit = defineEmits<{ select: [id: string]; ask: [question: string] }>()

const question = ref('')
const log = ref<HTMLElement | null>(null)

function submit(): void {
  const text = question.value.trim()
  if (text === '' || props.thinking || props.disabled) return
  emit('ask', text)
  question.value = ''
}

watch(
  () => [props.messages.length, props.thinking],
  async () => {
    await nextTick()
    log.value?.scrollTo({ top: log.value.scrollHeight })
  },
)
</script>

<template>
  <div class="chat">
    <div class="who" role="tablist" aria-label="Whom to question">
      <button
        v-for="p in witnesses"
        :key="p.id"
        role="tab"
        :aria-selected="selected === p.id"
        :class="{ on: selected === p.id }"
        @click="$emit('select', p.id)"
      >
        {{ p.name }}
      </button>
    </div>

    <p v-if="selected === null" class="hint">Choose whom to question.</p>
    <template v-else>
      <div ref="log" class="log" aria-live="polite">
        <p v-if="messages.length === 0" class="hint">Ask the first question: where they were, whom they saw, what they did.</p>
        <div v-for="(m, i) in messages" :key="i" class="msg" :class="m.from">
          <span v-if="m.from === 'witness' && m.mood" class="mood">{{ m.mood }}</span>
          <span :class="{ degraded: m.degraded }">{{ m.text }}</span>
        </div>
        <div v-if="thinking" class="msg witness thinking">the witness is thinking…</div>
      </div>
      <form class="ask" @submit.prevent="submit">
        <input
          v-model="question"
          maxlength="500"
          placeholder="Your question…"
          aria-label="Question to the witness"
          :disabled="disabled"
        />
        <button type="submit" :disabled="thinking || disabled || question.trim() === ''">Ask</button>
      </form>
    </template>
  </div>
</template>

<style scoped>
.chat {
  display: grid;
  gap: 10px;
}
.who {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.who button {
  background: var(--panel-2);
  color: var(--text);
  border: 1px solid var(--line);
  border-radius: 999px;
  padding: 4px 12px;
  cursor: pointer;
}
.who button.on {
  background: var(--accent-dim);
  border-color: var(--accent);
}
.log {
  display: grid;
  align-content: start;
  gap: 8px;
  height: 280px;
  overflow-y: auto;
  padding: 10px;
  background: var(--bg);
  border-radius: 10px;
}
.msg {
  max-width: 85%;
  padding: 8px 12px;
  border-radius: 12px;
  display: grid;
  gap: 2px;
}
.msg.player {
  justify-self: end;
  background: var(--accent-dim);
}
.msg.witness {
  background: var(--panel-2);
}
.mood {
  font-size: 0.7rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--muted);
}
.degraded {
  font-style: italic;
  color: var(--muted);
}
.thinking {
  color: var(--muted);
  font-style: italic;
}
.hint {
  margin: 0;
  color: var(--muted);
}
/* The field and the button look like one control: a shared frame that lights up as a whole. */
.ask {
  display: flex;
  gap: 6px;
  padding: 5px;
  background: var(--bg);
  border: 1px solid var(--line);
  border-radius: 999px;
  transition: border-color 0.15s;
}
.ask:focus-within {
  border-color: var(--accent);
}
.ask input {
  flex: 1;
  min-width: 0;
  background: transparent;
  border: 0;
  outline: none;
  padding: 6px 14px;
}
.ask button {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 20px;
  border: 0;
  border-radius: 999px;
  background: var(--accent);
  color: #1a1405;
  font-weight: 600;
  transition:
    filter 0.15s,
    background-color 0.15s;
}
.ask button::after {
  content: '→';
}
.ask button:hover:not(:disabled) {
  filter: brightness(1.1);
}
.ask button:disabled {
  background: var(--panel-2);
  color: var(--muted);
  opacity: 1;
}
</style>
