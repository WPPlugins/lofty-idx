<template>
  <Dropdown class="lofty-single-select-box" :left="-1" :top="40" @toggle="toggle"
            border-hover-color="#3858E9" border-radius="2px"
            :menu-style="{width: '100%', padding: '0'}">
    <span class="lofty-show-name">{{ showName }}</span>
    <template #menu>
      <ul class="lofty-result-list">
        <im-input v-if="options.length>=10" v-model:value="searchWord" @focus.stop="()=>{}" searchable></im-input>

        <template v-if="loading">
          <li class="lofty-result-item">Loading..</li>
        </template>

        <template v-else>
          <li v-if="rest.options === null" class="lofty-result-item" @click="changeAll">
            <span>Any</span>
            <i v-show="condition.length===0" class="lofty_iconfont lofty-icon-checked"></i>
          </li>
          <li v-for="item in showOptions" class="lofty-result-item" @click="change(item)">
            <span>{{item.label}}</span>
            <i v-show="condition.includes(item.value)" class="lofty_iconfont lofty-icon-checked"></i>
          </li>
        </template>
      </ul>
    </template>
  </Dropdown>
</template>

<script setup>
import http from "@/api/index.js";
import Dropdown from "@/components/dropdown/index.vue";
import ImInput from "@/components/input/index.vue";
import {ref, watch} from "vue";

const { config, initialCondition, ...rest } = defineProps({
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
  }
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

watch(()=> rest.options, (newValue) => {
  if(newValue && newValue.length > 0) {
    options.value = newValue
  }
})

const showOptions = computed(()=>{
  if(searchWord.value) {
    return options.value.filter(item => item.label.includes(searchWord.value))
  }
  return options.value
})

const showName = computed(()=>{
  if(condition.value.length === 1) {
    const firstCond=condition.value[0]
    const find = options.value.find(item => item.value === firstCond)
    return find?.label || firstCond || config.label
  }
  return 'Any'
})

function change(item) {
  condition.value = [item.value]
  updateCondition(condition.value)
}
function changeAll() {
  condition.value = []
  updateCondition(condition.value)
}

function toggle(open) {
  if(open && rest.options === null && showOptions.value.length == 0) {
    getOptions()
  }
}
async function getOptions() {
  try{
    loading.value=true
    const res = await http.get('/search/center/condition/options', { data: {conditionName: config.name}})
    if(res.status.code === 0) {
      options.value = res.data
    }
  } catch(err){
    console.error('fetch condition options failed: ', err)
  } finally {
    loading.value=false
  }
}
</script>

<style scoped lang="scss">
@use "@/styles/common/variables" as *;

.lofty-single-select-box {
  border: 1px solid $gray-600;
  padding: 10px 12px;
  border-radius: $radius-small;
  //margin-right: 10px;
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
    .lofty-result-item {
      font-size: 14px;
      font-weight: 400;
      line-height: 40px;
      text-align: left;
      padding: 0 10px;
      display: flex;
      justify-content: space-between;
      cursor: pointer;
      &:hover {
        background: $gray-100;
      }
      > i{
        font-size: 14px;
      }
    }
  }
}
</style>