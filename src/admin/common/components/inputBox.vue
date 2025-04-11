<template>
  <div class="lofty-input-box">
    <div class="lofty-input-range">
      <date-picker v-if="isDate"
                   v-model:date="min"
                   :placeholder="minPlaceholder"
                   @input="syncValue"
                   valueFormat="timestamp">
      </date-picker>
      <input v-else :value="showMin" @input="inputFilter($event, false)" @blur="blur" type="text"
             :placeholder="minPlaceholder" :style="inputPaddingStyle">
      <span v-if="isMoney" class="lofty-unit-text" style="left: 12px">$</span>
      <span v-if="unit" class="lofty-unit-text" style="left: 43%;color: #aaa">{{ unit }}</span>
      <div class="lofty-line"></div>
      <date-picker v-if="isDate"
                   v-model:date="max"
                   :placeholder="maxPlaceholder"
                   @input="syncValue"
                   valueFormat="timestamp">
      </date-picker>
      <input v-else :value="showMax" @input="inputFilter($event, true)" @blur="blur" type="text"
             :placeholder="maxPlaceholder" :style="inputPaddingStyle">
      <span v-if="isMoney" class="lofty-unit-text" style="right: calc(50% - 30px)">$</span>
      <span v-if="unit" class="lofty-unit-text" style="right: 8px; color: #aaa">{{ unit }}</span>
    </div>
  </div>
</template>

<script setup>
import DatePicker from "@/components/date-picker/index.vue";
const { config, initialCondition } = defineProps({
  config: {
    type: Object,
    default: ()=> ({})
  },
  initialCondition: {
    type: String,
    default: ''
  }
})
const emit = defineEmits(['update:condition']);
const condition = ref(initialCondition || '')
const updateCondition = newVal => {
  emit('update:condition', newVal)
}

// common start
const [min, max] = [ref(''), ref('')]
const mask = config.mask

if(condition.value) {
  const arr = condition.value.split(',')
  min.value = arr[0]
  max.value = arr[1]
}

watch(()=> condition.value, (val)=>{
  if(!val) {
    min.value = '';
    max.value = '';
  }
})

const minPlaceholder = computed(()=>{
  return mask.minTitle.replace('#global_name#', config.label)
})
const maxPlaceholder = computed(()=>{
  return mask.maxTitle.replace('#global_name#', config.label)
})
// common end

const unit = ref('')
if(config.dataType === 'sqft') {
  unit.value = 'sqft'
}
const isMoney = computed(()=>{
  return config.dataType === 'money'
})
const isDate = computed(()=>{
  return config.dataType === 'date'
})

const inputPaddingStyle = computed(()=>{
  const left = isMoney.value ? 26 : 18
  const right = unit.value ? 35 : 12
  return {
    paddingLeft: `${left}px`,
    paddingRight: `${right}px`
  }
})
// unit end

// interaction start
function blur() {
  if(min.value && max.value && +min.value > +max.value)  {
    [min.value, max.value] = [max.value, min.value]
  }
  syncValue()
}

function syncValue() {
  nextTick(()=>{
    condition.value = [toNumberValue(min.value), toNumberValue(max.value)].join(',')
    updateCondition(condition.value)
  })
}

function toNumberValue(val) {
  if(val) {
    return String(val).replace(/,/g, '')
  }
  return val
}

function formatValue(val) {
  if(['sqft', 'money', 'float'].includes(config.dataType)) {
    return String(val).replace(/\B(?=(\d{3})+(?!\d))/g, ",")
  }
  return val
}

const showMin = computed(()=>{
  return formatValue(min.value)
})
const showMax = computed(()=>{
  return formatValue(max.value)
})

function inputFilter(e, bool) {
  let value = e.target.value?.trim() || '';
  if(config.dataType === 'float' || unit.value === 'acre') {
     value = value.replace(/[^0-9.]/g, '');
  } else {
     value =  value.replace(/\D/g, '');
  }
  if(config.dataType === 'year') {
     value = value.slice(0, 4)
  }
  if(unit.value === 'sqft') {
     value = value.slice(0, 9)
  }
  e.target.value = value
  if(bool) {
    max.value = value
  } else {
    min.value = value
  }
}
</script>

<style scoped lang="scss">
@use "@/styles/media" as *;

.lofty-input-box {
  display: flex;
  align-items: center;
  column-gap: 10px;
  height: 40px;
  .lofty-suggestion-list {
    margin-top: 13px;
    max-height: 220px;
    overflow-y: auto;
    .lofty-suggestion-item {
      list-style: none;
      height: 40px;
      font-size: 14px;
      font-weight: 400;
      line-height: 40px;
      color: #111;
      padding-left: 10px;
      cursor: pointer;
      display: flex;
      justify-content: space-between;
      column-gap: 5px;
      &:hover {
        background: rgba(17, 17, 17, 0.051);
      }
      .lofty_iconfont {
        margin-right: 10px;
      }
    }
  }
}

.option-dropdown {
  width: 80px;
  :deep(> div:first-child) {
    display: flex;
    align-items: center;
    justify-content: space-around;
  }
}

.lofty-input-range {
  position: relative;
  display: flex;
  align-items: center;
  flex: 1;
  .lofty-line {
    width: 10px;
    height: 1px;
    background-color: #505050;
    margin: 0 5px;
  }
  input {
    flex: 1;
    height: 40px;
    border: 1px solid $gray-600;
    border-radius: $radius-small;
    position: relative;
    display: flex;
    align-items: center;
    padding: 5px 12px;
    &:hover,
    &:focus {
        border-color: $color-theme;
        box-shadow: none;
    }
    @include media-600 {
      width: 0;
    }
  }
  .lofty-unit-text {
    position: absolute;
    font-size: 14px;
    color: #949494;
  }
}
</style>