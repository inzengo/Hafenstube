<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'

/*
 * Eigen datumkiezer: de standaard van de browser kan geen weekdagen blokkeren.
 * Gesloten dagen (openingstijden + afwijkende dagen) zijn hier niet aan te klikken.
 */
const props = defineProps({
  modelValue: { type: String, default: '' },
  min: { type: String, required: true },
  max: { type: String, required: true },
  closedWeekdays: { type: Array, default: () => [] }, // 1 = ma … 7 = zo
  closedRanges: { type: Array, default: () => [] },   // [{ from, until, note }]
  invalid: { type: Boolean, default: false }
})
const emit = defineEmits(['update:modelValue'])

const open = ref(false)
const root = ref(null)
const grid = ref(null)

const pad = (n) => String(n).padStart(2, '0')
const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
const parse = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d) }

const minDate = computed(() => parse(props.min))
const maxDate = computed(() => parse(props.max))
function startOfMonth(d) { return new Date(d.getFullYear(), d.getMonth(), 1) }

// Openen op de eerste maand met echt keuze: zijn er in de eerste maand nog maar
// 1–2 dagen te boeken (bv. eind november), dan meteen de volgende maand tonen.
function initialMonth() {
  if (props.modelValue) return startOfMonth(parse(props.modelValue))
  const first = startOfMonth(minDate.value)
  const end = new Date(first.getFullYear(), first.getMonth() + 1, 0)
  let bookable = 0
  for (let d = new Date(minDate.value); d <= end; d.setDate(d.getDate() + 1)) {
    if (closedReason(d) === '') bookable++
  }
  const next = new Date(first.getFullYear(), first.getMonth() + 1, 1)
  return bookable < 3 && next <= maxDate.value ? next : first
}

const view = ref(startOfMonth(minDate.value))

const monthLabel = computed(() => view.value.toLocaleDateString('nl-NL', { month: 'long', year: 'numeric' }))
const weekdays = ['ma', 'di', 'wo', 'do', 'vr', 'za', 'zo']
const todayIso = iso(new Date())

function closedReason(d) {
  const s = iso(d)
  if (d < minDate.value) return s === todayIso ? 'Voor vandaag reserveer je telefonisch' : null
  if (d > maxDate.value) return 'Nog niet online te reserveren'
  const range = props.closedRanges.find((r) => s >= r.from && s <= r.until)
  if (range) return range.note || 'Gesloten'
  const weekday = d.getDay() || 7
  if (props.closedWeekdays.includes(weekday)) return `Op ${d.toLocaleDateString('nl-NL', { weekday: 'long' })} zijn we gesloten`
  return ''
}

const days = computed(() => {
  const first = view.value
  const offset = (first.getDay() + 6) % 7 // maandag eerst
  const total = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate()
  const cells = Array.from({ length: offset }, () => null)
  for (let i = 1; i <= total; i++) {
    const d = new Date(first.getFullYear(), first.getMonth(), i)
    const reason = closedReason(d)
    cells.push({
      iso: iso(d),
      day: i,
      disabled: reason !== '',
      past: d < minDate.value,
      reason,
      today: iso(d) === todayIso,
      label: d.toLocaleDateString('nl-NL', { weekday: 'long', day: 'numeric', month: 'long' })
    })
  }
  return cells
})

const canPrev = computed(() => view.value > startOfMonth(minDate.value))
const canNext = computed(() => view.value < startOfMonth(maxDate.value))
function shift(n) { view.value = new Date(view.value.getFullYear(), view.value.getMonth() + n, 1) }

const display = computed(() => props.modelValue
  ? parse(props.modelValue).toLocaleDateString('nl-NL', { weekday: 'long', day: 'numeric', month: 'long' })
  : '')

function select(cell) {
  if (!cell || cell.disabled) return
  emit('update:modelValue', cell.iso)
  open.value = false
}

async function toggle() {
  open.value = !open.value
  if (open.value) {
    view.value = initialMonth()
    await nextTick()
    grid.value?.querySelector('[aria-selected="true"], button:not([disabled])')?.focus()
  }
}

function onKey(e) { if (e.key === 'Escape') open.value = false }
function onClickOutside(e) { if (open.value && root.value && !root.value.contains(e.target)) open.value = false }
onMounted(() => document.addEventListener('pointerdown', onClickOutside))
onBeforeUnmount(() => document.removeEventListener('pointerdown', onClickOutside))
watch(() => props.min, () => { if (view.value < startOfMonth(minDate.value)) view.value = startOfMonth(minDate.value) })
</script>

<template>
  <div ref="root" class="dp" :class="{ 'dp--open': open }" @keydown="onKey">
    <button type="button" class="dp__trigger" :class="{ 'is-empty': !modelValue, 'is-invalid': invalid }"
            :aria-expanded="open" aria-haspopup="dialog" @click="toggle">
      <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M7 2h2v2h6V2h2v2h3a1 1 0 0 1 1 1v15a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h3V2Zm12 8H5v9h14v-9ZM5 6v2h14V6H5Z"/></svg>
      <span>{{ display || 'Kies een datum' }}</span>
      <svg class="dp__chev" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" d="m6 9 6 6 6-6"/></svg>
    </button>

    <Transition name="dp-pop">
      <div v-if="open" class="dp__pop" role="dialog" aria-label="Kies een datum">
        <div class="dp__head">
          <button type="button" class="dp__nav" :disabled="!canPrev" aria-label="Vorige maand" @click="shift(-1)">‹</button>
          <strong>{{ monthLabel }}</strong>
          <button type="button" class="dp__nav" :disabled="!canNext" aria-label="Volgende maand" @click="shift(1)">›</button>
        </div>
        <div class="dp__weekdays" aria-hidden="true">
          <span v-for="w in weekdays" :key="w">{{ w }}</span>
        </div>
        <div ref="grid" class="dp__grid" role="grid">
          <template v-for="(cell, i) in days" :key="cell ? cell.iso : 'e' + i">
            <span v-if="!cell" />
            <button v-else type="button" class="dp__day"
                    :class="{ 'is-today': cell.today, 'is-closed': cell.disabled && !cell.past, 'is-past': cell.past, 'is-selected': cell.iso === modelValue }"
                    :disabled="cell.disabled" :aria-selected="cell.iso === modelValue"
                    :aria-label="cell.label + (cell.reason ? ` – ${cell.reason}` : '')"
                    :title="cell.reason || ''" @click="select(cell)">
              {{ cell.day }}
            </button>
          </template>
        </div>
        <p class="dp__legend"><span class="dp__swatch" /> Gesloten of niet online te reserveren</p>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.dp { position: relative; }
.dp__trigger {
  width: 100%; display: flex; align-items: center; gap: 12px; text-align: left; cursor: pointer;
  font: inherit; color: var(--cream); background: var(--ink); border: 1px solid var(--ink-3);
  border-radius: 10px; padding: 14px 16px; transition: border-color .2s, box-shadow .2s;
}
.dp__trigger:hover { border-color: #5a5152; }
.dp--open .dp__trigger, .dp__trigger:focus-visible { border-color: var(--gold); box-shadow: 0 0 0 3px rgba(164,135,72,.18); outline: none; }
.dp__trigger svg { color: var(--gold); flex: none; }
.dp__trigger span { flex: 1; text-transform: capitalize; }
.dp__trigger.is-empty span { color: #8a817a; text-transform: none; }
.dp__trigger.is-invalid { border-color: #d9895a; }
.dp__chev { transition: transform .2s; color: #8a817a !important; }
.dp--open .dp__chev { transform: rotate(180deg); }

.dp__pop {
  position: absolute; z-index: 30; top: calc(100% + 8px); left: 0; width: min(340px, 100%);
  min-width: 300px; background: #fff; color: var(--text); border-radius: 14px; padding: 18px;
  box-shadow: 0 24px 60px -18px rgba(0,0,0,.55), 0 0 0 1px rgba(0,0,0,.04);
}
.dp__head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
.dp__head strong { font-family: var(--serif); font-size: 1.35rem; font-weight: 600; text-transform: capitalize; }
.dp__nav {
  width: 36px; height: 36px; border-radius: 50%; border: 1px solid var(--line); background: #fff;
  font-size: 1.3rem; line-height: 1; cursor: pointer; color: var(--ink); transition: background .15s, border-color .15s;
}
.dp__nav:hover:not(:disabled) { border-color: var(--gold); background: var(--cream); }
.dp__nav:disabled { opacity: .3; cursor: default; }
.dp__weekdays, .dp__grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; }
.dp__weekdays span { text-align: center; font-size: .72rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); padding: 4px 0 6px; }
.dp__day {
  aspect-ratio: 1; border: 0; border-radius: 50%; background: none; cursor: pointer;
  font: 500 .95rem var(--sans); color: var(--ink); position: relative; transition: background .15s, color .15s, transform .15s;
}
.dp__day:hover:not(:disabled) { background: var(--cream); transform: scale(1.06); }
.dp__day.is-today::after { content: ''; position: absolute; bottom: 5px; left: 50%; width: 4px; height: 4px; margin-left: -2px; border-radius: 50%; background: var(--gold); }
.dp__day.is-selected { background: var(--gold); color: #fff; }
.dp__day.is-selected::after { background: #fff; }
.dp__day:disabled { cursor: not-allowed; }
.dp__day.is-past { color: #cdc5bb; }
.dp__day.is-closed { color: #b9aea3; text-decoration: line-through; background: repeating-linear-gradient(-45deg, transparent 0 4px, rgba(35,31,32,.05) 4px 6px); }
.dp__legend { display: flex; align-items: center; gap: 8px; margin: 12px 0 0; font-size: .75rem; color: var(--muted); }
.dp__swatch { width: 14px; height: 14px; border-radius: 50%; background: repeating-linear-gradient(-45deg, #f2ede4 0 3px, #ddd4c7 3px 5px); }

.dp-pop-enter-active, .dp-pop-leave-active { transition: opacity .18s ease, transform .18s ease; }
.dp-pop-enter-from, .dp-pop-leave-to { opacity: 0; transform: translateY(-6px) scale(.98); }
@media (max-width: 520px) { .dp__pop { min-width: 0; width: 100%; } }
</style>
