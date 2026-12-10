<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import AccuseDialog from './components/AccuseDialog.vue'
import BranchPanel from './components/BranchPanel.vue'
import CaseMap from './components/CaseMap.vue'
import EvidenceBoard from './components/EvidenceBoard.vue'
import InterrogationChat from './components/InterrogationChat.vue'
import ObservationList from './components/ObservationList.vue'
import TimeSlider from './components/TimeSlider.vue'
import { hourOf } from './lib/time'
import { useGame } from './state'

const game = useGame()
const tab = ref<'witnesses' | 'board' | 'branches'>('witnesses')
const accusing = ref(false)

onMounted(() => void game.resume())

const file = computed(() => game.caseFile.value)
const suspects = computed(() => file.value?.people.filter((p) => p.id !== file.value?.victimId) ?? [])
const victim = computed(() => file.value?.people.find((p) => p.id === file.value?.victimId))
const locationName = (id: string | null): string => file.value?.locations.find((l) => l.id === id)?.name ?? ''

const here = computed(() =>
  game.currentEvidence.value.observations.filter(
    (o) => o.locationId === game.selectedLocation.value && hourOf(o.time) === game.selectedHour.value,
  ),
)
const inspectedHere = computed(() =>
  game.currentEvidence.value.inspections.filter((i) => i.locationId === game.selectedLocation.value).map((i) => i.hour),
)
const alreadyInspected = computed(() => game.selectedHour.value !== null && inspectedHere.value.includes(game.selectedHour.value))
const counts = computed(() => {
  const result: Record<string, number> = {}
  for (const o of game.currentEvidence.value.observations) {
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
          <span v-if="game.isOpen.value">Inspections left: {{ game.view.value.inspectionsLeft }}</span>
        </template>
        <button class="ghost" @click="game.leave()">New case</button>
      </div>
    </header>

    <p v-if="game.error.value" class="error" role="alert">{{ game.error.value }}</p>

    <section v-if="!game.view.value" class="hero">
      <h2>The town falls asleep, and the clockmaker will not live to see the morning</h2>
      <p>
        You can rewind time, search places at any hour and question witnesses. The simulation decides who is guilty,
        witnesses only tell what they saw. One accusation per case.
      </p>
      <button class="primary" :disabled="game.busy.value" @click="game.start()">Start the case</button>
    </section>

    <section v-else-if="game.view.value.status === 'preparing'" class="hero">
      <h2>The town is living through the day…</h2>
      <p>The world is simulating the evening and the night. This takes a few seconds.</p>
      <div class="spinner" aria-hidden="true" />
    </section>

    <template v-else-if="file">
      <section v-if="game.isClosed.value" class="verdict" :class="game.view.value.status" role="status">
        <h2 v-if="game.view.value.status === 'solved'">Case solved!</h2>
        <h2 v-else>Wrong suspect</h2>
        <p>
          You accused:
          <strong>{{ file.people.find((p) => p.id === game.view.value?.accusedId)?.name }}</strong>.
        </p>
        <button class="primary" @click="game.leave()">New case</button>
      </section>

      <section class="dossier" aria-label="Case file">
        <p class="dossier-title">Case file <span>Murder</span></p>
        <dl>
          <div>
            <dt>Victim</dt>
            <dd>{{ victim?.name }}</dd>
          </div>
          <div>
            <dt>Time</dt>
            <dd class="time">{{ file.crimeTime }}</dd>
          </div>
          <div>
            <dt>Scene</dt>
            <dd>{{ locationName(file.crimeLocationId) }}</dd>
          </div>
        </dl>
      </section>

      <div class="grid">
        <section class="panel">
          <h2>Place and time</h2>
          <div v-if="game.branches.value.length > 0" class="timelines" role="group" aria-label="Timeline">
            <button :class="{ on: game.activeBranchId.value === null }" @click="game.activeBranchId.value = null">Main</button>
            <button
              v-for="(b, i) in game.branches.value"
              :key="b.id"
              :class="{ on: game.activeBranchId.value === b.id }"
              :disabled="!b.ready"
              @click="game.activeBranchId.value = b.id"
            >
              Branch {{ i + 1 }}{{ b.ready ? '' : ' …' }}
            </button>
          </div>
          <p v-if="game.activeBranch.value" class="branch-note">
            You are watching an alternative timeline: at {{ game.activeBranch.value.time }} you sent {{ file.people.find((p) => p.id === game.activeBranch.value?.personId)?.name }}
            to {{ locationName(game.activeBranch.value.locationId) }}.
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
                ? 'Pick a place on the map'
                : alreadyInspected
                  ? 'Inspected (view again for free)'
                  : `Inspect: ${locationName(game.selectedLocation.value)}, ${game.selectedHour.value}`
            }}
          </button>
          <ObservationList v-if="game.selectedLocation.value" :observations="here" :people="file.people" />
        </section>

        <section class="panel">
          <div class="tabs" role="tablist">
            <button role="tab" :aria-selected="tab === 'witnesses'" :class="{ on: tab === 'witnesses' }" @click="tab = 'witnesses'">
              Interrogation
            </button>
            <button role="tab" :aria-selected="tab === 'branches'" :class="{ on: tab === 'branches' }" @click="tab = 'branches'">
              Timelines
            </button>
            <button role="tab" :aria-selected="tab === 'board'" :class="{ on: tab === 'board' }" @click="tab = 'board'">
              Evidence board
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
          <BranchPanel
            v-else-if="tab === 'branches'"
            :branches="game.branches.value"
            :branches-left="game.branchesLeft.value"
            :active-id="game.activeBranchId.value"
            :people="file.people"
            :locations="file.locations"
            :hours="game.hours.value"
            :start="file.start"
            :crime-time="file.crimeTime"
            :victim-id="file.victimId"
            :default-location="game.selectedLocation.value"
            :default-hour="game.selectedHour.value"
            :main="game.evidence.value"
            :evidence-of="game.branchEvidence"
            :busy="game.busy.value"
            @intervene="(i) => game.intervene(i)"
            @show="(id) => (game.activeBranchId.value = id)"
          />
          <EvidenceBoard
            v-else
            :observations="game.evidence.value.observations"
            :pinned="game.pinned.value"
            :people="file.people"
            :locations="file.locations"
            :trace="file.trace"
          />

          <button v-if="game.isOpen.value" class="danger wide" @click="accusing = true">Name the culprit</button>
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
