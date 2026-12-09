<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import AccuseDialog from './components/AccuseDialog.vue'
import CaseMap from './components/CaseMap.vue'
import EvidenceBoard from './components/EvidenceBoard.vue'
import InterrogationChat from './components/InterrogationChat.vue'
import ObservationList from './components/ObservationList.vue'
import TimeSlider from './components/TimeSlider.vue'
import { hourOf } from './lib/time'
import { useGame } from './state'

const game = useGame()
const tab = ref<'witnesses' | 'board'>('witnesses')
const accusing = ref(false)

onMounted(() => void game.resume())

const file = computed(() => game.caseFile.value)
const suspects = computed(() => file.value?.people.filter((p) => p.id !== file.value?.victimId) ?? [])
const victim = computed(() => file.value?.people.find((p) => p.id === file.value?.victimId))
const locationName = (id: string | null): string => file.value?.locations.find((l) => l.id === id)?.name ?? ''

const here = computed(() =>
  game.evidence.value.observations.filter(
    (o) => o.locationId === game.selectedLocation.value && hourOf(o.time) === game.selectedHour.value,
  ),
)
const inspectedHere = computed(() =>
  game.evidence.value.inspections.filter((i) => i.locationId === game.selectedLocation.value).map((i) => i.hour),
)
const alreadyInspected = computed(() => game.selectedHour.value !== null && inspectedHere.value.includes(game.selectedHour.value))
const counts = computed(() => {
  const result: Record<string, number> = {}
  for (const o of game.evidence.value.observations) {
    if (hourOf(o.time) === game.selectedHour.value) result[o.locationId] = (result[o.locationId] ?? 0) + 1
  }
  return result
})
const canInspect = computed(
  () => game.isOpen.value && game.selectedLocation.value !== null && game.selectedHour.value !== null && !game.busy.value,
)
const messages = computed(() => (game.witnessId.value ? (game.chats[game.witnessId.value] ?? []) : []))

async function accuse(id: string): Promise<void> {
  await game.accuse(id)
  accusing.value = false
}
</script>

<template>
  <main class="app">
    <header class="top">
      <h1>Chrono<span>Detective</span></h1>
      <div v-if="game.view.value" class="status">
        <template v-if="file">
          <strong>{{ file.title }}</strong>
          <span v-if="game.isOpen.value">Оглядів лишилось: {{ game.view.value.inspectionsLeft }}</span>
        </template>
        <button class="ghost" @click="game.leave()">Нова справа</button>
      </div>
    </header>

    <p v-if="game.error.value" class="error" role="alert">{{ game.error.value }}</p>

    <section v-if="!game.view.value" class="hero">
      <h2>Містечко засинає, а годинникар не доживе до ранку</h2>
      <p>
        Ви можете перемотати час, обшукати місця в будь-яку годину й допитати свідків. Винного визначає симуляція,
        свідки лише розповідають те, що бачили. Один звинувачувальний вердикт на справу.
      </p>
      <button class="primary" :disabled="game.busy.value" @click="game.start()">Почати справу</button>
    </section>

    <section v-else-if="game.view.value.status === 'preparing'" class="hero">
      <h2>Містечко проживає добу…</h2>
      <p>Світ моделює вечір і ніч. Це займе кілька секунд.</p>
      <div class="spinner" aria-hidden="true" />
    </section>

    <template v-else-if="file">
      <section v-if="game.isClosed.value" class="verdict" :class="game.view.value.status" role="status">
        <h2 v-if="game.view.value.status === 'solved'">Справу розкрито!</h2>
        <h2 v-else>Це не той</h2>
        <p>
          Ви звинуватили:
          <strong>{{ file.people.find((p) => p.id === game.view.value?.accusedId)?.name }}</strong>.
        </p>
        <button class="primary" @click="game.leave()">Нова справа</button>
      </section>

      <div class="grid">
        <section class="panel">
          <h2>Місце й час</h2>
          <p class="crime">
            {{ victim?.name }}: злочин о {{ file.crimeTime }}, {{ locationName(file.crimeLocationId) }}.
          </p>
          <CaseMap
            :locations="file.locations"
            :crime-location-id="file.crimeLocationId"
            :selected="game.selectedLocation.value"
            :counts="counts"
            @select="(id) => (game.selectedLocation.value = id)"
          />
          <TimeSlider
            v-model="game.selectedHour.value"
            :hours="game.hours.value"
            :crime-time="file.crimeTime"
            :inspected="inspectedHere"
          />
          <button class="primary wide" :disabled="!canInspect" @click="game.inspect()">
            {{
              game.selectedLocation.value === null
                ? 'Оберіть місце на карті'
                : alreadyInspected
                  ? 'Оглянуто (безкоштовно переглянути)'
                  : `Оглянути: ${locationName(game.selectedLocation.value)}, ${game.selectedHour.value}`
            }}
          </button>
          <ObservationList v-if="game.selectedLocation.value" :observations="here" :people="file.people" />
        </section>

        <section class="panel">
          <div class="tabs" role="tablist">
            <button role="tab" :aria-selected="tab === 'witnesses'" :class="{ on: tab === 'witnesses' }" @click="tab = 'witnesses'">
              Допит
            </button>
            <button role="tab" :aria-selected="tab === 'board'" :class="{ on: tab === 'board' }" @click="tab = 'board'">
              Дошка доказів
            </button>
          </div>

          <InterrogationChat
            v-if="tab === 'witnesses'"
            :witnesses="suspects"
            :selected="game.witnessId.value"
            :messages="messages"
            :thinking="game.thinking.value"
            :disabled="!game.isOpen.value"
            @select="(id) => (game.witnessId.value = id)"
            @ask="(q) => game.ask(q)"
          />
          <EvidenceBoard
            v-else
            :observations="game.evidence.value.observations"
            :pinned="game.pinned.value"
            :people="file.people"
            :locations="file.locations"
            :trace="file.trace"
          />

          <button v-if="game.isOpen.value" class="danger wide" @click="accusing = true">Назвати винного</button>
        </section>
      </div>

      <AccuseDialog
        v-if="accusing"
        :suspects="suspects"
        :busy="game.busy.value"
        @accuse="accuse"
        @cancel="accusing = false"
      />
    </template>
  </main>
</template>
