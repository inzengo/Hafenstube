<script setup>
import { ref, reactive, computed, watch } from 'vue'
import DatePicker from './DatePicker.vue'

const props = defineProps({
  config: { type: Object, required: true },
  contact: { type: Object, required: true }
})

const parties = computed(() => Array.from({ length: props.config.maxParty }, (_, i) => i + 1))

const form = reactive({
  party: 2,
  date: '',
  time: '',
  name: '',
  email: '',
  phone: '',
  message: '',
  consent: false,
  website: '' // honeypot tegen spam-bots
})
const showMessage = ref(false)
const state = ref('idle') // idle | sending | done | error
const errors = ref({})
const generalError = ref('')
const result = ref(null)

// Beschikbare tijden komen van de server: die kent openingstijden, sluitingsdagen en capaciteit
const slots = reactive({ loading: false, available: false, reason: '', times: [] })
let requestId = 0

async function loadTimes() {
  if (!form.date) return
  const id = ++requestId
  slots.loading = true
  try {
    const res = await fetch(`/reserveren/beschikbaarheid?date=${form.date}&party=${form.party}`, {
      headers: { Accept: 'application/json' }
    })
    const data = await res.json()
    if (id !== requestId) return // er is intussen een nieuwere aanvraag
    slots.available = data.available
    slots.reason = data.reason ?? ''
    slots.times = data.times ?? []
    if (!slots.times.includes(form.time)) form.time = ''
  } catch {
    if (id === requestId) Object.assign(slots, { available: false, times: [], reason: 'Tijden ophalen mislukt. Probeer het opnieuw of bel ons.' })
  } finally {
    if (id === requestId) slots.loading = false
  }
}
watch(() => [form.date, form.party], () => { errors.value = {}; loadTimes() })

// Tijden gegroepeerd: middag / avond
const timeGroups = computed(() => {
  const groups = [
    { label: 'Middag', times: slots.times.filter((t) => t < '17:00') },
    { label: 'Avond', times: slots.times.filter((t) => t >= '17:00') }
  ]
  return groups.filter((g) => g.times.length)
})

const summary = computed(() => {
  if (!form.date) return ''
  const d = new Date(form.date + 'T12:00').toLocaleDateString('nl-NL', { weekday: 'short', day: 'numeric', month: 'short' })
  return [d, form.time, `${form.party} ${form.party === 1 ? 'persoon' : 'personen'}`].filter(Boolean).join(' · ')
})

const canSubmit = computed(() =>
  state.value !== 'sending' && form.consent && form.name && form.email && form.phone && form.date && form.time
)

function csrf() {
  return document.querySelector('meta[name="csrf-token"]')?.content ?? ''
}

async function submit() {
  errors.value = {}
  generalError.value = ''
  state.value = 'sending'
  try {
    const res = await fetch('/reserveren', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
      body: JSON.stringify(form)
    })
    const data = await res.json().catch(() => ({}))
    if (res.status === 422) {
      errors.value = Object.fromEntries(Object.entries(data.errors ?? {}).map(([k, v]) => [k, v[0]]))
      if (errors.value.time || errors.value.date) loadTimes()
      state.value = 'idle'
      return
    }
    if (res.status === 429) throw new Error('Te veel aanvragen achter elkaar. Probeer het later opnieuw')
    if (res.status === 419) throw new Error('De pagina is verlopen. Ververs de pagina en probeer het opnieuw')
    if (!res.ok) throw new Error(`Serverfout ${res.status}`)
    result.value = data
    state.value = 'done'
  } catch (e) {
    state.value = 'error'
    generalError.value = `${e.message}. Bel ons gerust op ${props.contact.phone}.`
  }
}

function reset() {
  Object.assign(form, { date: '', time: '', message: '', consent: false })
  result.value = null
  state.value = 'idle'
}

const firstName = computed(() => form.name.split(' ')[0])
</script>

<template>
  <div class="rf">
    <div v-if="!config.enabled" class="rf__done">
      <h3>Online reserveren is gesloten</h3>
      <p>Bel ons op <a :href="`tel:${contact.phoneIntl}`">{{ contact.phone }}</a>, dan regelen we het telefonisch.</p>
    </div>

    <Transition v-else name="rf-swap" mode="out-in">
      <div v-if="state === 'done'" key="done" class="rf__done" role="status">
        <svg class="rf__check" viewBox="0 0 52 52" aria-hidden="true">
          <circle cx="26" cy="26" r="24" fill="none" />
          <path fill="none" d="M15 27l7 7 15-16" />
        </svg>
        <p class="eyebrow">{{ result?.status === 'confirmed' ? 'Bevestigd' : 'Aanvraag ontvangen' }}</p>
        <h3>Bedankt, {{ firstName }}!</h3>
        <p>
          <template v-if="result?.status === 'confirmed'">Je reservering</template>
          <template v-else>Je aanvraag</template>
          voor <strong>{{ form.party }} {{ form.party === 1 ? 'persoon' : 'personen' }}</strong> op
          <strong>{{ result?.date_label }} om {{ form.time }}</strong>
          <template v-if="result?.status === 'confirmed'"> staat genoteerd. Je ontvangt een bevestiging per e-mail.</template>
          <template v-else> is binnen. Je krijgt een e-mail zodra we hem hebben bevestigd.</template>
        </p>
        <button class="btn btn--ghost" @click="reset">Nog een reservering</button>
      </div>

      <form v-else key="form" novalidate @submit.prevent="submit">
        <!-- 1. Personen -->
        <fieldset class="rf__step">
          <legend><span class="rf__num">1</span> Met hoeveel personen?</legend>
          <div class="rf__party">
            <button v-for="n in parties" :key="n" type="button"
                    :class="{ active: form.party === n }" :aria-pressed="form.party === n"
                    @click="form.party = n">{{ n }}</button>
          </div>
          <small>Met meer dan {{ config.maxParty }}? <a :href="`tel:${contact.phoneIntl}`">Bel ons even</a>.</small>
        </fieldset>

        <!-- 2. Datum -->
        <div class="rf__step">
          <p class="rf__label"><span class="rf__num">2</span> Wanneer kom je?</p>
          <DatePicker v-model="form.date" :min="config.firstDate" :max="config.lastDate"
                      :closed-weekdays="config.closedWeekdays" :closed-ranges="config.closedRanges"
                      :invalid="!!errors.date" />
          <p v-if="errors.date" class="rf__error">{{ errors.date }}</p>
        </div>

        <!-- 3. Tijd -->
        <div class="rf__step">
          <p class="rf__label"><span class="rf__num">3</span> Hoe laat?</p>
          <p v-if="!form.date" class="rf__hint">Kies eerst een datum, dan zie je de beschikbare tijden.</p>
          <div v-else-if="slots.loading" class="rf__times rf__times--loading" aria-busy="true">
            <span v-for="i in 8" :key="i" class="rf__skeleton" />
          </div>
          <p v-else-if="!slots.available" class="rf__warn">{{ slots.reason }}</p>
          <div v-else class="rf__groups">
            <div v-for="g in timeGroups" :key="g.label" class="rf__group">
              <span class="rf__group-label">{{ g.label }}</span>
              <div class="rf__times" role="radiogroup" :aria-label="`Tijden ${g.label.toLowerCase()}`">
                <button v-for="(t, i) in g.times" :key="t" type="button" role="radio"
                        :aria-checked="form.time === t" :class="{ active: form.time === t }"
                        :style="{ '--i': i }" @click="form.time = t">{{ t }}</button>
              </div>
            </div>
          </div>
          <p v-if="errors.time" class="rf__error">{{ errors.time }}</p>
        </div>

        <!-- 4. Gegevens -->
        <fieldset class="rf__step">
          <legend><span class="rf__num">4</span> Je gegevens</legend>
          <div class="rf__fields">
            <label class="rf__field rf__field--full">
              <input v-model.trim="form.name" type="text" autocomplete="name" maxlength="100" placeholder=" " required />
              <span>Naam</span>
              <em v-if="errors.name">{{ errors.name }}</em>
            </label>
            <label class="rf__field">
              <input v-model.trim="form.email" type="email" autocomplete="email" maxlength="150" placeholder=" " required />
              <span>E-mail</span>
              <em v-if="errors.email">{{ errors.email }}</em>
            </label>
            <label class="rf__field">
              <input v-model.trim="form.phone" type="tel" autocomplete="tel" maxlength="30" placeholder=" " required />
              <span>Telefoon</span>
              <em v-if="errors.phone">{{ errors.phone }}</em>
            </label>
            <button v-if="!showMessage" type="button" class="rf__link" @click="showMessage = true">+ Opmerking toevoegen (allergie, kinderstoel, hond…)</button>
            <label v-else class="rf__field rf__field--full">
              <textarea v-model="form.message" rows="3" maxlength="500" placeholder=" " />
              <span>Opmerking</span>
            </label>
          </div>
        </fieldset>

        <input v-model="form.website" class="rf__hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" />

        <label class="rf__consent">
          <input v-model="form.consent" type="checkbox" required />
          <span>Ik ga akkoord met het <a href="/privacy" target="_blank">privacybeleid</a>. We gebruiken je gegevens alleen voor deze reservering.</span>
        </label>

        <p v-if="generalError" class="rf__error" role="alert">{{ generalError }}</p>

        <div class="rf__footer">
          <Transition name="rf-fade">
            <p v-if="summary" class="rf__summary">{{ summary }}</p>
          </Transition>
          <button class="btn rf__submit" type="submit" :disabled="!canSubmit">
            <span v-if="state === 'sending'" class="rf__spinner" aria-hidden="true" />
            {{ state === 'sending' ? 'Versturen…' : config.autoConfirm ? 'Reserveren' : 'Reservering aanvragen' }}
          </button>
        </div>
      </form>
    </Transition>
  </div>
</template>

<style scoped>
.rf {
  background: linear-gradient(180deg, #2f2a2b 0%, var(--ink-2) 100%);
  border: 1px solid var(--ink-3); border-radius: 18px; padding: clamp(24px, 4vw, 40px);
  box-shadow: 0 40px 80px -40px rgba(0,0,0,.7);
}
form { display: grid; gap: 28px; }
.rf__step { border: 0; padding: 0; margin: 0; min-width: 0; }
legend, .rf__label {
  display: flex; align-items: center; gap: 10px; margin: 0 0 14px; padding: 0;
  font-family: var(--serif); font-size: 1.35rem; color: var(--cream);
}
.rf__num {
  display: inline-grid; place-items: center; width: 26px; height: 26px; border-radius: 50%;
  border: 1px solid var(--gold); color: var(--gold-light); font: 600 .78rem var(--sans);
}
small { display: block; color: #8a817a; font-size: .82rem; margin-top: 10px; }
small a { color: var(--gold-light); }

/* personen */
.rf__party { display: flex; gap: 8px; flex-wrap: wrap; }
.rf__party button {
  width: 50px; height: 50px; border-radius: 50%; border: 1px solid var(--ink-3);
  background: rgba(255,255,255,.02); color: var(--cream); font: 500 1.3rem var(--serif); cursor: pointer;
  transition: background .2s, border-color .2s, transform .2s, box-shadow .2s;
}
.rf__party button:hover { border-color: var(--gold); transform: translateY(-2px); }
.rf__party button.active { background: var(--gold); border-color: var(--gold); color: #fff; box-shadow: 0 8px 20px -8px rgba(164,135,72,.8); }

/* tijden */
.rf__hint { margin: 0; font-size: .9rem; color: #8a817a; }
.rf__groups { display: grid; gap: 14px; }
.rf__group-label { display: block; font-size: .7rem; font-weight: 600; letter-spacing: .16em; text-transform: uppercase; color: #8a817a; margin-bottom: 8px; }
.rf__times { display: grid; grid-template-columns: repeat(auto-fill, minmax(76px, 1fr)); gap: 8px; }
.rf__times button {
  padding: 11px 0; border-radius: 10px; border: 1px solid var(--ink-3); background: rgba(255,255,255,.02);
  color: var(--cream); font: 500 .95rem var(--sans); cursor: pointer; font-variant-numeric: tabular-nums;
  transition: background .2s, border-color .2s, transform .2s;
  animation: chip-in .35s both; animation-delay: calc(var(--i) * 25ms);
}
.rf__times button:hover { border-color: var(--gold); transform: translateY(-2px); }
.rf__times button.active { background: var(--gold); border-color: var(--gold); color: #fff; }
.rf__skeleton { height: 44px; border-radius: 10px; background: linear-gradient(90deg, #353031 0%, #403a3b 50%, #353031 100%); background-size: 200% 100%; animation: shimmer 1.2s infinite; }
@keyframes shimmer { to { background-position: -200% 0; } }
@keyframes chip-in { from { opacity: 0; transform: translateY(6px); } }

/* gegevens met zwevende labels */
.rf__fields { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.rf__field { position: relative; display: block; }
.rf__field--full { grid-column: 1 / -1; }
.rf__field input, .rf__field textarea {
  width: 100%; font: inherit; color: var(--cream); background: var(--ink);
  border: 1px solid var(--ink-3); border-radius: 10px; padding: 22px 16px 8px; resize: vertical;
  transition: border-color .2s, box-shadow .2s;
}
.rf__field input:hover, .rf__field textarea:hover { border-color: #5a5152; }
.rf__field input:focus, .rf__field textarea:focus { outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(164,135,72,.18); }
.rf__field span {
  position: absolute; left: 17px; top: 15px; color: #8a817a; pointer-events: none;
  transition: transform .18s, font-size .18s, color .18s; transform-origin: left top;
}
.rf__field input:focus + span, .rf__field input:not(:placeholder-shown) + span,
.rf__field textarea:focus + span, .rf__field textarea:not(:placeholder-shown) + span {
  transform: translateY(-9px); font-size: .72rem; color: var(--gold-light); letter-spacing: .04em;
}
.rf__field em { display: block; font-style: normal; font-size: .8rem; color: #f0b27a; margin-top: 6px; }
.rf__link { grid-column: 1 / -1; background: none; border: 0; color: var(--gold-light); font: inherit; font-size: .9rem; text-align: left; padding: 2px 0; cursor: pointer; }
.rf__hp { position: absolute; left: -9999px; }

.rf__consent { display: flex; gap: 12px; align-items: flex-start; font-size: .85rem; color: var(--muted-dark); cursor: pointer; }
.rf__consent input { margin-top: 2px; accent-color: var(--gold); width: 18px; height: 18px; flex: none; }
.rf__consent a { color: var(--gold-light); }

.rf__warn, .rf__error { margin: 8px 0 0; font-size: .9rem; color: #f0b27a; }
.rf__warn { margin: 0; padding: 12px 14px; border-radius: 10px; background: rgba(240,178,122,.08); border: 1px solid rgba(240,178,122,.25); }

.rf__footer { display: grid; gap: 12px; padding-top: 4px; }
.rf__summary {
  margin: 0; padding: 12px 16px; border-radius: 10px; background: rgba(164,135,72,.1);
  border: 1px dashed rgba(164,135,72,.45); color: var(--gold-light); font-weight: 500; text-align: center;
}
.rf__submit { width: 100%; padding: 18px; border-radius: 10px; font-size: .85rem; }
.rf__spinner { width: 16px; height: 16px; border-radius: 50%; border: 2px solid rgba(255,255,255,.4); border-top-color: #fff; animation: spin .7s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

/* bevestiging */
.rf__done { text-align: center; padding: 12px 0; }
.rf__done h3 { font-size: 2.3rem; color: var(--cream); }
.rf__done p { color: #d8cfc4; }
.rf__done .eyebrow { justify-content: center; }
.rf__done a { color: var(--gold-light); }
.rf__done strong { color: var(--gold-light); font-weight: 600; }
.rf__check { width: 72px; height: 72px; margin: 0 auto 18px; display: block; }
.rf__check circle { stroke: var(--gold); stroke-width: 2; stroke-dasharray: 151; stroke-dashoffset: 151; animation: draw .6s ease forwards; }
.rf__check path { stroke: var(--gold-light); stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; stroke-dasharray: 36; stroke-dashoffset: 36; animation: draw .35s .5s ease forwards; }
@keyframes draw { to { stroke-dashoffset: 0; } }

.rf-swap-enter-active, .rf-swap-leave-active { transition: opacity .25s, transform .25s; }
.rf-swap-enter-from { opacity: 0; transform: translateY(10px); }
.rf-swap-leave-to { opacity: 0; transform: translateY(-10px); }
.rf-fade-enter-active, .rf-fade-leave-active { transition: opacity .2s; }
.rf-fade-enter-from, .rf-fade-leave-to { opacity: 0; }

@media (max-width: 520px) {
  .rf__fields { grid-template-columns: 1fr; }
  .rf__party { flex-wrap: nowrap; gap: 6px; }
  .rf__party button { flex: 1 1 0; width: auto; height: auto; max-width: 50px; aspect-ratio: 1; font-size: 1.15rem; }
}
</style>
