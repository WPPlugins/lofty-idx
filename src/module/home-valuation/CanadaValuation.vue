<template>
  <div class="canada-valuation" :class="`is-${view}`">
    <div v-if="view === 'loading'" class="cv-state" role="status">
      <span class="cv-spinner cv-spinner-large"></span>
      <h2 class="cv-title">Checking recent home sales</h2>
      <p class="cv-desc">We’re looking for comparable homes near your address.</p>
    </div>

    <div v-else-if="view === 'sent'" class="cv-state">
      <h2 class="cv-title">Your request has been sent</h2>
      <p class="cv-desc">
        {{ agentName }} will review your home and follow up using the contact details you provided.
      </p>
      <button
        v-if="isReady"
        type="button"
        class="cv-link"
        @click="showSent = false"
      >
        View my estimate
      </button>
    </div>

    <form
      v-else-if="view === 'form'"
      class="cv-form"
      novalidate
      @submit.prevent="submit"
    >
      <h2 class="cv-title">
        {{
          canCancel
            ? 'Review your home details'
            : 'Tell us about your home'
        }}
      </h2>
      <p class="cv-desc">
        {{
          canCancel
            ? 'Update any details that are missing or incorrect.'
            : 'We’ll use these details to find similar homes sold nearby.'
        }}
      </p>
      <div class="cv-fields">
        <div class="cv-field">
          <label :for="`${uid}-type`">
            Property type
          </label>
          <select
            :id="`${uid}-type`"
            v-model="form.type"
            :class="{ empty: !form.type, invalid: errors.type }"
            :disabled="requesting"
            @change="errors.type = ''"
          >
            <option value="" disabled>
              Select type
            </option>
            <option
              v-for="item in typeOptions"
              :key="item.value"
              :value="item.value"
            >
              {{ item.label }}
            </option>
          </select>
          <span v-if="errors.type" class="cv-error" role="alert">{{ errors.type }}</span>
        </div>
        <div class="cv-field">
          <label :for="`${uid}-beds`">
            Bedrooms
          </label>
          <select
            :id="`${uid}-beds`"
            v-model="form.beds"
            :class="{ empty: form.beds === '', invalid: errors.beds }"
            :disabled="requesting"
            @change="errors.beds = ''"
          >
            <option value="" disabled>
              Select
            </option>
            <option
              v-for="item in bedOptions"
              :key="item.value"
              :value="item.value"
            >
              {{ item.label }}
            </option>
          </select>
          <span v-if="errors.beds" class="cv-error" role="alert">{{ errors.beds }}</span>
        </div>
        <div class="cv-field cv-field-wide">
          <div class="cv-label-row">
            <label :for="`${uid}-area`">
              {{
                form.exact
                  ? 'Living area'
                  : 'Living area range'
              }}
            </label>
            <button
              type="button"
              class="cv-switch"
              :disabled="requesting"
              @click="toggleAreaMode"
            >
              {{
                form.exact
                  ? 'Use a range'
                  : 'Use exact size'
              }}
            </button>
          </div>
          <div v-if="form.exact" class="cv-input-wrap">
            <input
              :id="`${uid}-area`"
              v-model="form.area"
              type="text"
              inputmode="numeric"
              autocomplete="off"
              maxlength="10"
              :placeholder="'e.g. 1,200'"
              :class="{ invalid: errors.area }"
              :disabled="requesting"
              @input="errors.area = ''"
            />
            <span class="cv-suffix">sq ft</span>
          </div>
          <select
            v-else
            :id="`${uid}-area`"
            v-model="form.bracket"
            :class="{ empty: !form.bracket, invalid: errors.area }"
            :disabled="requesting"
            @change="errors.area = ''"
          >
            <option value="" disabled>
              Select a size range
            </option>
            <option
              v-for="item in bracketOptions"
              :key="item.value"
              :value="item.value"
            >
              {{ item.label }}
            </option>
          </select>
          <span v-if="errors.area" class="cv-error" role="alert">{{ errors.area }}</span>
        </div>
      </div>
      <button type="submit" class="cv-button" :disabled="requesting">
        {{
          canCancel
            ? 'Update my estimate'
            : 'Get my estimate'
        }}
      </button>
      <p v-if="estimateFailed" class="cv-error cv-error-center" role="alert">
        Your request didn’t go through. Please try again.
      </p>
      <button
        v-if="canCancel"
        type="button"
        class="cv-link"
        @click="editing = false"
      >
        Cancel
      </button>
      <template v-else>
        <button
          type="button"
          class="cv-link"
          :disabled="requesting"
          @click="requestValuation"
        >
          <span v-if="requesting" class="cv-spinner"></span>
          {{ requestText('Request a free agent valuation instead') }}
        </button>
        <p v-if="requestFailed" class="cv-error cv-error-center" role="alert">
          Your request didn’t go through. Please try again.
        </p>
      </template>
    </form>

    <div v-else-if="view === 'range'" class="cv-range">
      <p class="cv-range-heading">Estimated home value (CAD)</p>
      <h2 class="cv-price">
        <span>{{ formatPrice(valuation.low) }}</span>
        <i class="cv-dash" aria-hidden="true"></i>
        <span>{{ formatPrice(valuation.high) }}</span>
      </h2>
      <p class="cv-desc">Based on recent sales of similar homes nearby.</p>
      <p class="cv-desc cv-note">It may not reflect renovations, condition or unique features. An agent can review those details with you.</p>
      <div class="cv-facts">
        <span v-for="fact in facts" :key="fact" class="cv-fact">{{ fact }}</span>
        <button
          v-if="valuation.editable && !valuation.cmaRequested"
          type="button"
          class="cv-link"
          :disabled="requesting"
          @click="startEdit"
        >
          Edit details
        </button>
      </div>
      <p v-if="valuation.cmaRequested" class="cv-requested">
        Agent valuation requested
      </p>
      <template v-else-if="valuation.editable && inlineRequest">
        <button
          type="button"
          class="cv-button"
          :disabled="requesting"
          @click="requestValuation"
        >
          <span v-if="requesting" class="cv-spinner"></span>
          {{ requestText('Request a free agent valuation') }}
        </button>
        <p v-if="requestFailed" class="cv-error cv-error-center" role="alert">
          Your request didn’t go through. Please try again.
        </p>
      </template>
    </div>

    <div v-else class="cv-state">
      <h2 v-if="view === 'few'" class="cv-title">
        Not enough similar sales nearby
      </h2>
      <p class="cv-desc">
        {{
          view === 'few'
            ? `We couldn’t find enough recent sales to estimate your home’s value. ${agentName} can review your home and prepare a free valuation.`
            : `Automatic estimates aren't available for this property type yet. ${agentName} can review your home and prepare a free valuation.`
        }}
      </p>
      <button
        type="button"
        class="cv-button"
        :disabled="requesting"
        @click="requestValuation"
      >
        <span v-if="requesting" class="cv-spinner"></span>
        {{ requestText('Request a free agent valuation') }}
      </button>
      <p v-if="requestFailed" class="cv-error cv-error-center" role="alert">
        Your request didn’t go through. Please try again.
      </p>
      <button
        type="button"
        class="cv-link"
        :disabled="requesting"
        @click="startEdit"
      >
        Review home details
      </button>
    </div>
  </div>
</template>


<script setup>
const PROPERTY_TYPES = [
  ['DETACHED', 'Detached'],
  ['SEMI_DETACHED', 'Semi-detached'],
  ['TOWNHOUSE', 'Townhouse'],
  ['CONDO_APARTMENT', 'Condo apartment'],
  ['CONDO_TOWNHOUSE', 'Condo townhouse'],
  ['DUPLEX', 'Duplex'],
  ['OTHER', 'Other']
];
const SQFT_BRACKETS = [
  [null, 499],
  [500, 699],
  [700, 899],
  [900, 1099],
  [1100, 1299],
  [1300, 1499],
  [1500, 1749],
  [1750, 1999],
  [2000, 2499],
  [2500, 2999],
  [3000, 3499],
  [3500, 3999],
  [4000, 4999],
  [5000, null]
];
const MIN_SQFT = 101;
const MAX_SQFT = 19999;
const WHOLE_NUMBER = /^(?:\d+|\d{1,3}(?:,\d{3})+)$/;

const formatNumber = value => Number(value).toLocaleString('en-US');
const bracketKey = (min, max) => `${min ?? ''}-${max ?? ''}`;
const noErrors = () => ({ type: '', beds: '', area: '' });

const props = defineProps({
  valuation: { type: Object, required: true },
  agentName: { type: String, default: '' },
  estimating: { type: Boolean, default: false },
  estimateFailed: { type: Boolean, default: false },
  requesting: { type: Boolean, default: false },
  requestFailed: { type: Boolean, default: false },
  inlineRequest: { type: Boolean, default: false }
});
const emit = defineEmits(['estimate', 'request']);

const uid = `cv-${getCurrentInstance().uid}`;
const editing = ref(false);
const otherSelected = ref(false);
const showSent = ref(false);
const form = ref(buildForm());
const errors = ref(noErrors());

const isReady = computed(() => props.valuation.status === 'READY');
const view = computed(() => {
  if (props.estimating) {
    return 'loading';
  }
  if (showSent.value || (props.valuation.cmaRequested && !isReady.value)) {
    return 'sent';
  }
  if (editing.value) {
    return 'form';
  }
  if (otherSelected.value) {
    return 'other';
  }
  if (isReady.value) {
    return 'range';
  }
  return props.valuation.status === 'INSUFFICIENT' ? 'few' : 'form';
});
const canCancel = computed(() => editing.value && props.valuation.status !== 'NEED_INFO');
const typeOptions = PROPERTY_TYPES.map(([value, label]) => ({ value, label }));
const bedOptions = [0, 1, 2, 3, 4, 5, 6].map(count => ({
  value: String(count),
  label: bedOptionLabel(count)
}));
const bracketOptions = computed(() => {
  const options = SQFT_BRACKETS.map(([min, max]) => ({
    value: bracketKey(min, max),
    label: areaLabel(min, max)
  }));
  const { sqftMin, sqftMax } = props.valuation;
  const matched = bracketKey(sqftMin, sqftMax);
  if (matched !== '-' && !options.some(item => item.value === matched)) {
    options.push({ value: matched, label: areaLabel(sqftMin, sqftMax) });
  }
  return options;
});
const facts = computed(() => {
  const { propertyType, bedrooms, sqft, sqftMin, sqftMax } = props.valuation;
  const type = PROPERTY_TYPES.find(([value]) => value === propertyType)?.[1];
  const area = sqft ? `${formatNumber(sqft)} sq ft` : areaLabel(sqftMin, sqftMax);
  return [type, bedFactLabel(bedrooms), area];
});

watch(
  () => props.valuation,
  (next, prev) => {
    if (next.cmaRequested && !prev.cmaRequested) {
      showSent.value = true;
      editing.value = false;
      otherSelected.value = false;
      return;
    }
    editing.value = false;
  }
);

function buildForm() {
  const { propertyType, bedrooms, sqft, sqftMin, sqftMax } = props.valuation;
  const bracket = bracketKey(sqftMin, sqftMax);
  return {
    type: propertyType || '',
    beds: bedrooms == null ? '' : String(bedrooms),
    exact: !!sqft || bracket === '-',
    area: sqft ? formatNumber(sqft) : '',
    bracket: bracket === '-' ? '' : bracket
  };
}
function bedOptionLabel(count) {
  if (count === 0) {
    return 'Studio';
  }
  return count === 6 ? '6+' : String(count);
}
function bedFactLabel(count) {
  if (count === 0) {
    return 'Studio';
  }
  return count === 1 ? '1 bed' : `${bedOptionLabel(count)} beds`;
}
function areaLabel(min, max) {
  if (min == null) {
    return `Under ${formatNumber(max + 1)} sq ft`;
  }
  if (max == null) {
    return `${formatNumber(min)}+ sq ft`;
  }
  return `${formatNumber(min)}–${formatNumber(max)} sq ft`;
}
function formatPrice(value) {
  return `$${formatNumber(value)}`;
}
function requestText(text) {
  if (props.requesting) {
    return 'Sending request…';
  }
  return props.requestFailed ? 'Try again' : text;
}
function toggleAreaMode() {
  form.value.exact = !form.value.exact;
  errors.value.area = '';
}
function requestValuation() {
  emit('request', otherSelected.value ? { propertyType: 'OTHER' } : {});
}
function startEdit() {
  if (!otherSelected.value) {
    form.value = buildForm();
  }
  errors.value = noErrors();
  otherSelected.value = false;
  editing.value = true;
}
function areaPayload() {
  if (!form.value.exact) {
    const [min, max] = form.value.bracket.split('-');
    return {
      ...(min && { sqftMin: Number(min) }),
      ...(max && { sqftMax: Number(max) })
    };
  }
  return { sqft: Number(form.value.area.trim().replace(/,/g, '')) };
}
function areaError() {
  if (!form.value.exact) {
    return form.value.bracket ? '' : 'Choose a size range.';
  }
  const text = form.value.area.trim();
  if (!text) {
    return 'Enter a size or choose a range.';
  }
  if (!WHOLE_NUMBER.test(text)) {
    return 'Enter a positive whole number in square feet.';
  }
  const size = Number(text.replace(/,/g, ''));
  return size >= MIN_SQFT && size <= MAX_SQFT
    ? ''
    : 'Enter a size between 101 and 19,999 sq ft.';
}
function submit() {
  errors.value = {
    type: form.value.type ? '' : 'Select a property type.',
    beds: form.value.beds === '' ? 'Select the bedroom count.' : '',
    area: areaError()
  };
  if (errors.value.type || errors.value.beds || errors.value.area) {
    return;
  }
  if (form.value.type === 'OTHER') {
    otherSelected.value = true;
    editing.value = false;
    return;
  }
  editing.value = true;
  emit('estimate', {
    propertyType: form.value.type,
    bedrooms: Number(form.value.beds),
    ...areaPayload()
  });
}
</script>

<style scoped lang="scss">
.canada-valuation {
  --cv-accent: #4c84ff;
  width: 100%;
  padding: 20px 16px;
  box-sizing: border-box;
  text-align: center;
  font-family: var(--lofty-font-regular);
  font-size: 14px;
  line-height: 1.5;
  color: #202437;

  button {
    cursor: pointer;
    border: 0;
    background: none;
    font-family: inherit;
    &:disabled {
      cursor: not-allowed;
      opacity: 0.6;
    }
  }

  .cv-title {
    margin: 0;
    font-family: var(--lofty-font-bold);
    font-size: 20px;
    line-height: 1.3;
    color: inherit;
  }
  .cv-desc {
    max-width: 420px;
    margin: 6px auto 0;
    font-size: 13px;
    line-height: 1.55;
    opacity: 0.75;
  }
  .cv-note {
    font-size: 12px;
  }

  .cv-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 220px;
    .cv-button {
      max-width: 358px;
      margin-top: 20px;
    }
    .cv-link {
      margin-top: 12px;
    }
  }
  .cv-fields {
    display: grid;
    grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr);
    gap: 14px 12px;
    margin: 20px 0 16px;
    text-align: left;
  }
  .cv-field-wide {
    grid-column: 1 / -1;
  }
  .cv-field label {
    display: block;
    margin-bottom: 6px;
    font-family: var(--lofty-font-bold);
    font-size: 13px;
    line-height: 18px;
  }
  .cv-label-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 6px;
    label {
      margin: 0;
    }
  }
  .cv-switch {
    padding: 0;
    font-size: 12px;
    line-height: 18px;
    color: var(--cv-accent);
    &:hover {
      text-decoration: underline;
    }
  }
  select,
  input {
    display: block;
    width: 100%;
    height: 44px;
    padding: 10px 12px;
    box-sizing: border-box;
    border: 1px solid #c6c8d1;
    border-radius: 4px;
    background-color: #fff;
    font-family: inherit;
    font-size: 14px;
    line-height: 22px;
    color: #191919;
    outline: 0;
    &:focus {
      border-color: var(--cv-accent);
    }
    &.invalid {
      border-color: #f0454c;
    }
  }
  select.empty {
    color: #a0a3af;
    option {
      color: #191919;
    }
  }
  .cv-input-wrap {
    position: relative;
    input {
      padding-right: 56px;
    }
  }
  .cv-suffix {
    position: absolute;
    top: 50%;
    right: 12px;
    transform: translateY(-50%);
    font-size: 13px;
    color: #797e8b;
    pointer-events: none;
  }
  .cv-error {
    display: block;
    margin-top: 6px;
    font-size: 12px;
    line-height: 1.4;
    color: #f0454c;
    &.cv-error-center {
      text-align: center;
    }
  }

  .cv-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    min-height: 44px;
    padding: 10px 16px;
    box-sizing: border-box;
    background: #111;
    font-family: var(--lofty-font-regular);
    font-size: 14px;
    line-height: 1.3;
    color: #fff;
  }
  .cv-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 2px;
    font-size: 13px;
    line-height: 1.55;
    color: var(--cv-accent);
    text-decoration: underline;
    text-underline-offset: 3px;
  }
  .cv-form > .cv-link {
    margin-top: 10px;
  }

  .cv-range-heading {
    margin: 0;
    font-size: 14px;
    opacity: 0.75;
  }
  .cv-price {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 0.3em;
    margin: 8px 0;
    font-family: var(--lofty-font-bold);
    font-size: 32px;
    line-height: 1.25;
    color: inherit;
  }
  .cv-dash {
    width: 0.6em;
    height: 0.08em;
    border-radius: 0.04em;
    background: currentColor;
  }
  .cv-facts {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 6px 14px;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid rgba(128, 128, 128, 0.3);
    font-size: 12px;
    .cv-link {
      font-size: 12px;
    }
  }
  .cv-fact {
    white-space: nowrap;
  }
  .cv-range .cv-button {
    max-width: 330px;
    margin-top: 18px;
  }
  .cv-requested {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    margin: 16px 0 0;
    font-family: var(--lofty-font-bold);
    font-size: 13px;
    color: #1fb489;
  }

  .cv-spinner {
    display: inline-block;
    flex: none;
    width: 14px;
    height: 14px;
    border: 2px solid currentColor;
    border-right-color: transparent;
    border-radius: 50%;
    animation: cv-rotate 0.9s linear infinite;
    &.cv-spinner-large {
      width: 32px;
      height: 32px;
      margin-bottom: 16px;
      border-width: 3px;
      color: var(--cv-accent);
    }
  }
}
@keyframes cv-rotate {
  to {
    transform: rotate(360deg);
  }
}
@media (max-width: 600px) {
  .canada-valuation {
    .cv-price {
      font-size: 26px;
    }
  }
}
</style>
