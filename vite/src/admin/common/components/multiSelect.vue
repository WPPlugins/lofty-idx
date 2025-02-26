<template>
  <Dropdown class="lofty-multi-select-box" :left="0" :top="40" :clickMenuClose="false" @toggle="toggle"
            :menu-style="{width: '100%', padding: '0', top: 'calc(100% + 3px)'}" border-hover-color="#3858E9"
            border-radius="2px" ref="dropdown">
     <div class="lofty-input-tags" ref="tags">
      <template v-if="selectedOptions.length === 0">
        <label class="lofty-suggestion-tag">
          <span class="lofty-tag-text">{{anyLabel}}</span>
        </label>
      </template>
      <template v-else>
        <label v-for="option in selectedOptions" class="lofty-suggestion-tag">
          <span class="lofty-tag-text">{{ option.label}}</span>
          <IconClose2 @click.stop="removeOption(option)"/>
        </label>
        <input v-model="searchWord" type="text" class="lofty-search-input" ref="input-search" @change="dropdownRef.value?.open()">
      </template>
    </div>
     <template #menu>
       <ul class="lofty-result-list">
         <template v-if="loading">
           <li class="lofty-result-item">Loading..</li>
         </template>
         <template v-else>
           <li class="lofty-result-item" @click="changeAll">
             <Checkbox :model-value="condition.length === 0" :as-normal="true"></Checkbox>
             <span>{{anyLabel}}</span>
           </li>
           <li v-for="item in showOptions" class="lofty-result-item" @click="change(item)">
             <Checkbox :model-value="condition.includes(item.value)" :as-normal="true"></Checkbox>
             <span class="select-label">{{item.label}}</span>
           </li>
         </template>
       </ul>
     </template>
  </Dropdown>
</template>

<script setup>
import http from '@/api/index.js'
import Dropdown from '@/components/dropdown/index.vue'
import Checkbox from './checkBox.vue'
// import ImInput from "@/components/input/index.vue";
import {ref, watch, useTemplateRef, nextTick, onBeforeMount} from "vue";
import {IconClose2} from "@/admin/icons/index.js";

const { config, initialCondition, showDefaultLabel, getOptionFunc, anyLabel, ...rest } = defineProps({
  config: {
    type: Object,
    default: ()=> ({})
  },
  initialCondition: {
    type: Array,
    default: ()=> ([])
  },
  options: {
    type: [Array, null],
    default: null
  },
  showDefaultLabel: Boolean,
  anyLabel: {
    type: String,
    default: 'Any'
  },
  getOptionFunc: [Function, null]
})
const emit=defineEmits(['update:condition']);
const condition=ref(initialCondition || [])
const updateCondition = newVal => {
  emit('update:condition', newVal)
}
watch(()=> initialCondition, (newValue) => {
  condition.value = newValue;
})

const searchWord = ref('')
const loading = ref(false)
const options = ref(rest.options || [])

const dropdownRef=useTemplateRef('dropdown')
const inputRef=useTemplateRef('input-search')

const showOptions = computed(()=>{
  if(searchWord.value) {
    return options.value.filter(item => item.label.toLowerCase().indexOf(searchWord.value.toLowerCase()) > -1)
  }
  return options.value.map(v=> {
    if(!v.hasOwnProperty('value')){
      return {...v, value: v.name}
    }
    return v
  })
})

const selectedOptions=computed(()=> {
  return options.value.filter(v=> condition.value.includes(v.value || v.name))
})

function change(item) {
  const index = condition.value.indexOf(item.value)
  if(index === -1) {
    condition.value.push(item.value)
  } else {
    condition.value.splice(index, 1)
  }
  // dropdownRef.value.open(false)
  inputRef.value?.focus()
  condition.value = [...condition.value]
  updateCondition(condition.value)
}
function changeAll() {
  condition.value = []
  searchWord.value=''
  dropdownRef.value?.open(false)
  updateCondition(condition.value)
}
const removeOption = (item) => {
  const index = condition.value.indexOf(item.value)
  condition.value.splice(index, 1)
  // inputRef.value?.focus()
  condition.value = [...condition.value]
  updateCondition(condition.value)
};

function toggle(open) {
  if(open && rest.options === null && showOptions.value.length == 0) {
    getOptions()
  }
}
async function getOptions() {
  try{
    loading.value=true
    if(typeof getOptionFunc === 'function'){
      getOptionFunc(options)
    } else {
      const res = await http.get('/search/center/condition/options', { data: {conditionName: config.name}})
      if(res.status.code === 0) {
        options.value = res.data
      }
    }
  } catch(err){
    console.error('fetch condition options failed: ', err)
  } finally {
    loading.value=false
  }
}

onBeforeMount(()=> {
  if(rest.options === null) {
    getOptions()
  }
})
</script>

<style scoped lang="scss">
@use "@/styles/common/variables" as *;
@use "@/styles/common/mixins" as *;

.lofty-multi-select-box {
  border: 1px solid $gray-600;
  border-radius: $radius-small;
  min-height: 40px;
  padding: 2px 12px;
  box-sizing: border-box;
  .lofty-input-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    align-items: center;
    flex: 1;
    .lofty-search-input {
      display: inline-flex;
      border: none;
      outline: 0;
      flex: 1;
      //max-width: 100px;
      height: 33px;
      margin: 0;
      padding: 0 5px;
      font-family: inherit;
      font-size: inherit;
      line-height: inherit;
      background: inherit;
      text-overflow: ellipsis;
      white-space: nowrap;
      &:focus{
        border: none;
        outline: none;
        box-shadow: none;
      }
    }
  }

  .lofty-suggestion-tag {
    cursor: pointer;
    white-space: nowrap;
    display: inline-flex;
    justify-content: space-between;
    align-items: center;
    background-color: $color-theme-alpha-04;
    color: $color-theme;
    @include body-md;
    padding: 4px 8px;
    column-gap: 8px;
    .lofty-tag-text {
      text-overflow: ellipsis;
      overflow: hidden;
    }
  }

  .lofty-result-list {
    overflow: auto;
    max-height: 240px;
    min-width: 200px;
    max-width: 300%;
    .lofty-result-item {
      font-size: 14px;
      font-weight: 400;
      line-height: 40px;
      text-align: left;
      padding: 0 10px;
      display: flex;
      position: relative;
      column-gap: 8px;
      cursor: pointer;
      &:hover {
        background: $gray-100;
        border-radius: 2px;
      }
      .select-label {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 250px;
      }
    }
  }
}
</style>