<template>
  <div v-if="isMobile" class="lofty-in-more">
    <div class="lofty-switch-unit" v-if="showSwitch" @click="changeUnit">
      Switch to {{unit === 'sqft' ? 'acre': 'sqft'}}
    </div>
    <div class="flex-center lofty-input-range">
      <input :value="showMin" @input="inputFilter($event, false)" @blur="blur" @focus="focus('min')" type="text"
             :placeholder="minPlaceholder" :style="inputPaddingStyle" :readonly="isDate" inputmode="decimal">
      <span v-if="isMoney" class="lofty-unit-text" style="left: 5px">$</span>
      <span v-if="unit" class="lofty-unit-text" style="left: 37%;color: #aaa">{{ unit }}</span>
      <div class="lofty-line"></div>
      <input :value="showMax" @input="inputFilter($event, true)" @blur="blur" @focus="focus('max')" type="text"
             :placeholder="maxPlaceholder" :style="inputPaddingStyle" :readonly="isDate" inputmode="decimal">
      <span v-if="isMoney" class="lofty-unit-text" style="right: calc(50% - 24px)">$</span>
      <span v-if="unit" class="lofty-unit-text" style="right: 5px; color: #aaa">{{ unit }}</span>
    </div>
  </div>

  <Dropdown v-else class="lofty-input-box" :left="0" :clickMenuClose="false">
    <span class="lofty-show-name">{{ showName }}</span>
    <template #menu>
      <div class="lofty-switch-unit" v-if="showSwitch" @click="changeUnit">
        Switch to {{unit === 'sqft' ? 'acre': 'sqft'}}
      </div>
      <div class="flex-center lofty-input-range">
        <date-picker v-if="isDate"
                     v-model:date="min"
                     :placeholder="minPlaceholder"
                     @input="syncValue"
                     valueFormat="timestamp">
        </date-picker>
        <input v-else :value="showMin" @input="inputFilter($event, false)" @blur="blur" @focus="focus('min')" type="text"
               :placeholder="minPlaceholder" :style="inputPaddingStyle">
        <span v-if="isMoney" class="lofty-unit-text" style="left: 5px">$</span>
        <span v-if="unit" class="lofty-unit-text" style="left: 37%;color: #aaa">{{ unit }}</span>
        <div class="lofty-line"></div>
        <date-picker v-if="isDate"
                     v-model:date="max"
                     :placeholder="maxPlaceholder"
                     @input="syncValue"
                     valueFormat="timestamp">
        </date-picker>
        <input v-else :value="showMax" @input="inputFilter($event, true)" @blur="blur" @focus="focus('max')" type="text"
               :placeholder="maxPlaceholder" :style="inputPaddingStyle">
        <span v-if="isMoney" class="lofty-unit-text" style="right: calc(50% - 24px)">$</span>
        <span v-if="unit" class="lofty-unit-text" style="right: 2%; color: #aaa">{{ unit }}</span>
      </div>
      <ul v-if="option[optionType].length" class="lofty-suggestion-list">
        <li class="lofty-suggestion-item" @click="selectValue('')">
          <span>Any</span>
          <i v-show="!optionValue" class="lofty_iconfont lofty-icon-checked"></i>
        </li>
        <li v-for="item in option[optionType]"  class="lofty-suggestion-item" @click="selectValue(item)">
          <span><span v-if="isMoney">$</span>{{formatCommaValue(item)}}</span>
          <i v-show="optionValue===item" class="lofty_iconfont lofty-icon-checked"></i>
        </li>
      </ul>
    </template>
  </Dropdown>
</template>
<script setup>
import Dropdown from '../dropdown/index.vue';
import MCalendar from "../m-calendar/index.vue";
import DatePicker from "@/components/date-picker/index.vue";
import NumberFormat from "@/common/format/number-format.js";
import DateFormat from "@/common/format/date-format.js"
const model = defineModel()
const { config, uiConfig, showDefaultLabel, isMobile, modelValue } = defineProps({
  config: Object,
  uiConfig: Object,
  showDefaultLabel: Boolean,
  isMobile: Boolean,
  modelValue: String
})
// dataType: sqft,money,days,date,year,float,none
const { dataType } = config
// common start
const [min, max] = [ref(''), ref('')]
function formatCommaValue(val) {
  if(!val) {
    return ''
  }
  if(dataType === 'date') {
    return DateFormat('MM/dd/yyyy', +val)
  } else if(dataType === 'year') {
    return val
  }
  return String(val).replace(/\B(?=(\d{3})+(?!\d))/g, ",")
}
const showMin = computed(()=>{
  return formatCommaValue(min.value)
})
const showMax = computed(()=>{
  return formatCommaValue(max.value)
})
const mask = config.mask
const minPlaceholder = computed(()=>{
  return mask.minTitle.replace('#global_name#', config.label)
})
const maxPlaceholder = computed(()=>{
  return mask.maxTitle.replace('#global_name#', config.label)
})
function formatShowValue(val) {
  if(!val) {
    return ''
  }
  if(dataType === 'year') {
    return val
  } else if(isDate.value) {
    return DateFormat('MM/dd/yyyy', +val)
  } else if(isMoney.value){
    return NumberFormat(val, true, 2)
  } else {
    return String(val).replace(/\B(?=(\d{3})+(?!\d))/g, ",")
  }
}
const showName = computed(()=>{
  const defaultLabel = showDefaultLabel ? config.label: 'Any'
  if(min.value || max.value) {
    return `${isMoney.value?'$':''}${formatShowValue(min.value)}-${isMoney.value?'$':''}${formatShowValue(max.value)}
    ${unit.value || config.label}`
  }
  return defaultLabel
})
// common end
// unit start
const [unit, showSwitch] = [ref(''), ref(false)]
if(dataType === 'sqft') {
  const unitObj = uiConfig[config.name]
  if(unitObj && unitObj.sqft) {
    unit.value = unitObj.sqft || 'sqft'
  } else {
    unit.value = 'sqft'
    uiConfig[config.name] = { sqft: 'sqft'}
  }
  showSwitch.value = true
} else if(dataType === 'days') {
  unit.value = 'days'
}
const isMoney = computed(()=>{
  return dataType === 'money'
})
const isDate = computed(()=>{
  return dataType === 'date'
})
function changeUnit() {
  unit.value = unit.value === 'sqft' ? 'acre' : 'sqft'
  uiConfig[config.name].sqft = unit.value
  if(unit.value === 'sqft') {
    min.value = acreToSqft(min.value)
    max.value = acreToSqft(max.value)
  } else {
    min.value = sqftToAcre(min.value)
    max.value = sqftToAcre(max.value)
  }
}
function sqftToAcre(val) {
  if (!val && val !== 0) return '';
  val = (+val / 43560).toFixed(2).match(/(\d{0,3}\.\d{0,2})/);
  return (val && val[0]) || '';
}
function acreToSqft(val) {
  if (!val && val !== 0) return '';
  return (+val * 43560).toFixed(0);
}
const inputPaddingStyle = computed(()=>{
  const left = isMoney.value ? 20 : 10
  const right = unit.value ? 35 : 5
  return {
    paddingLeft: `${left}px`,
    paddingRight: `${right}px`
  }
})
// unit end
// option start
const optionType = ref('min')
const optionValue = computed(()=>{
  return optionType.value === 'min' ? +min.value : +max.value
})
const option = computed(()=>{
  const res = { min: [], max: []}
  if(mask.opt) {
    res.min = mask.opt.min.split('\n').map(Number)
    res.max = mask.opt.max.split('\n').map(Number)
  }
  return res
})
function selectValue(item) {
  if(optionType.value === 'min') {
    min.value = item
  } else {
    max.value = item
  }
  syncValue()
}
// option end

// interaction start
function blur() {
  if(min.value && max.value && +min.value > +max.value)  {
    [min.value, max.value] = [max.value, min.value]
  }
  syncValue()
}
function focus(type) {
  optionType.value = type
  if(isMobile && isDate.value) {
    const div = document.createElement('div')
    document.body.appendChild(div)
    createApp(MCalendar, {
      date: type === 'min' ? +min.value : +max.value,
      onChange: (val) => {
        if (type === 'min') {
          min.value = val
        } else {
          max.value = val
        }
        syncValue()
      },
    }).mount(div)
  }
}
function inputFilter(e, bool) {
  let value = e.target.value?.trim() || '';
  if(dataType === 'float' || unit.value === 'acre') {
    value = value.replace(/[^0-9.]/g, '');  // 过滤小数
  } else {
    value =  value.replace(/\D/g, '');  // 过滤整数
  }
  if(unit.value === 'acre' || dataType === 'float') {
    if (value.indexOf('.') !== -1) {
      // 分割整数部分和小数部分
      let parts = value.split('.');
      // 限制整数部分最多为3位
      parts[0] = parts[0].slice(0, 3);
      // 限制小数部分最多为2位
      parts[1] = parts[1].slice(0, 2);
      // 合并整数和小数部分
      value = parts.join('.');
    } else {
      // 如果没有小数点，整数部分最多3位
      value = value.slice(0, 3);
    }
  } else if(dataType === 'year') {
    value = value.slice(0, 4)
  } else {
    value = value.slice(0, 9)
  }
  e.target.value = value
  if(bool) {
    max.value = value
  } else {
    min.value = value
  }
}
function syncValue() {
  nextTick(()=>{
    model.value = [toNumberValue(min.value), toNumberValue(max.value)].join(',')
  })
}

function toNumberValue(val) {
  if(val) {
    return String(val).replace(/,/g, '')
  }
  return val
}
if(modelValue) {
  const arr = modelValue.split(',')
  min.value = arr[0]
  max.value = arr[1]
}
watch(()=> modelValue, (val)=>{
  if(!val) {
    min.value = '';
    max.value = '';
  }
})
</script>

<style lang="scss">
@use "@/styles/media" as *;
.lofty-input-box {
  border: 1px solid #dddddd;
  padding: 8px 15px;
  margin-right: 10px;
  .lofty-show-name {
    cursor: pointer;
    font-size: 14px;
    font-weight: 400;
    margin-right: 10px;
  }
  .lofty-suggestion-list {
    margin-top: 13px;
    max-height: 220px;
    overflow-y: auto;
    margin: 0;
    padding-left: 0;
    .lofty-suggestion-item {
      list-style: none;
      height: 44px;
      font-size: 14px;
      font-weight: 400;
      line-height: 44px;
      color: #111;
      padding-left: 10px;
      cursor: pointer;
      display: flex;
      justify-content: space-between;
      &:hover {
        background: rgba(17, 17, 17, 0.051);
      }
      .lofty_iconfont {
        margin-right: 10px;
      }
    }
  }
}
.lofty-in-more {
  .lofty-switch-unit {
    position: absolute;
    right: 0;
    top: 12px;
  }
}
.lofty-switch-unit {
  cursor: pointer;
  font-size: 14px;
  margin-bottom: 10px;
  margin-left: auto;
  width: fit-content;
}
.lofty-input-range {
  position: relative;
  .lofty-line {
    width: 10px;
    height: 1px;
    background-color: #505050;
    margin: 0 5px;
  }
  input {
    width: 160px;
    flex-grow: 1;
    height: 44px;
    border: 1px solid #dadada;
    position: relative;
    display: flex;
    align-items: center;
    padding-right: 5px!important;
    margin-bottom: 0!important;
  }
  input:focus-visible {
    outline: none!important;
  }
  .lofty-unit-text {
    position: absolute;
    font-size: 14px;
  }
}
</style>