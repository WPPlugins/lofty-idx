<template>
  <Dropdown class="lofty-single-select-box" :left="0" :clickMenuClose="false" @toggle="toggle">
    <span class="lofty-show-name">{{ showName }}</span>
    <template #menu>
      <ul class="lofty-result-list">
        <im-input v-if="options.length>=10" v-model:value="searchWord" @focus.stop="()=>{}" searchable></im-input>
        <li v-show="!loading" class="lofty-result-item" @click="changeAll">
          <span>Any</span>
          <i v-show="model.length===0" class="lofty_iconfont lofty-icon-checked"></i>
        </li>
        <li v-if="loading" class="lofty-result-item">loading</li>
        <li v-for="item in showOptions" class="lofty-result-item" @click="change(item)">
          <span>{{item.label}}</span>
          <i v-show="model.includes(item.value)" class="lofty_iconfont lofty-icon-checked"></i>
        </li>
      </ul>
    </template>
  </Dropdown>
</template>

<script setup>
import http from "@/api/index.js";
import Dropdown from "@/components/dropdown/index.vue";
import ImInput from "@/components/input/index.vue";
const model = defineModel({default: []})
const {config, showDefaultLabel, modelValue } = defineProps({
  config: Object,
  showDefaultLabel: Boolean,
  modelValue: Array
})
model.value = modelValue || []
const showName = computed(()=>{
  if(model.value.length === 1) {
    const find = options.value.find(item => item.value === model.value[0])
    return find?.label || model.value[0]|| config.label
  }
  return showDefaultLabel ? config.label: 'Any'
})
function change(item) {
  model.value = [item.value]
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

</script>
<style lang="scss">
.lofty-single-select-box {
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
      cursor: pointer;
      &:hover {
        background: rgba(17, 17, 17, 0.051);
      }
    }
  }
}
</style>