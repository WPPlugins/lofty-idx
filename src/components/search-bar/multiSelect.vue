<template>
  <Dropdown class="lofty-multi-select-box" :left="0" :clickMenuClose="false" @toggle="toggle">
     <span class="lofty-show-name">{{ showName }}</span>
     <template #menu>
       <ul class="lofty-result-list">
         <im-input v-if="options.length>=10" v-model:value="searchWord" @focus.stop="()=>{}" searchable></im-input>
         <li v-show="!loading" class="lofty-result-item" @click="changeAll">
           <span>Any</span>
           <Checkbox :model-value="isAny"></Checkbox>
         </li>
         <li v-if="loading" class="lofty-result-item loading">loading…</li>
         <li v-for="item in showOptions" class="lofty-result-item" @click="change(item)">
           <span class="select-label">{{item.label}}</span>
           <Checkbox :model-value="model.includes(item.value)"></Checkbox>
         </li>
       </ul>
     </template>
  </Dropdown>
</template>

<script setup>
import http from '@/api'
import Dropdown from '../dropdown/index.vue'
import Checkbox from './checkBox.vue'
import ImInput from "@/components/input/index.vue";
const model = defineModel({default: []})
const { config, showDefaultLabel, modelValue } = defineProps({
  config: Object,
  showDefaultLabel: Boolean,
  modelValue: Array
})
model.value = modelValue || []
function change(item) {
  const index = model.value.indexOf(item.value)
  if(index === -1) {
    model.value.push(item.value)
  } else {
    model.value.splice(index, 1)
  }
  model.value = [...model.value]
}
function changeAll() {
  model.value = []
}
const searchWord = ref('')
const loading = ref(true)
const options = ref([])
const showOptions = computed(()=>{
  if(searchWord.value) {
    return options.value.filter(item => item.label.toLowerCase().includes(searchWord.value.toLowerCase()))
  }
  return options.value
})
function toggle(val) {
  if(val && loading.value) {
    getOptions()
  }
}
async function getOptions() {
  const res = await http.get('/search/center/condition/options', { data: {conditionName: config.name}})
  if(res.status.code === 0) {
    options.value = res.data
    loading.value = false
  }
}
const showName = computed(()=>{
  if(model.value.length === 1) {
    const find = options.value.find(item => item.value === model.value[0])
    return find?.label || model.value[0] || config.label
  } else if(model.value.length > 1) {
    return `${config.label}(${model.value.length})`
  }
  return showDefaultLabel ? config.label: 'Any'
})

const isAny = computed(()=>{
  return model.value.length === 0
})
</script>

<style lang="scss">
.lofty-multi-select-box {
  border: 1px solid #dddddd;
  padding: 8px 15px;
  margin-right: 10px;
  .lofty-show-name {
    cursor: pointer;
    font-size: 14px;
    font-weight: 400;
    margin-right: 10px;
  }
  .lofty-result-list {
    overflow: auto;
    max-height: 240px;
    min-width: 200px;
    max-width: 300%;
    padding-left: 0;
    margin: 0;
    .lofty-result-item {
      font-size: 14px;
      font-weight: 400;
      line-height: 44px;
      text-align: left;
      padding: 0 10px;
      display: flex;
      justify-content: space-between;
      position: relative;
      cursor: pointer;
      &:hover {
        background: rgba(17, 17, 17, 0.051);
      }
      .select-label {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 250px;
      }
      &.loading{
        font-size: 12px;
        color: #aaa;
      }
    }
  }
}
</style>