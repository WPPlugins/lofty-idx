<template>
    <div class="lofty-input-suggestion"  v-out-click="outClick">
      <i class="lofty_iconfont lofty-icon-search"></i>
      <div class="lofty-input-tags">
        <input v-model="searchWord"  type="text" class="lofty-search-input" :placeholder="config.placeholder" @input="getSuggestion">
      </div>
      <ul v-show="suggestList.length || loading" class="lofty-suggestion-list">
        <li v-show="loading" class="lofty-suggestion-loading">loading...</li>
        <li v-for="group in suggestList" :key="group.type" class="lofty-suggestion-type">{{group.typeText || group.type}}
          <li v-for="item in group.list" :key="item.value" class="lofty-suggestion-item" @click.stop="selectValue(group,item)"> {{item.label}}</li>
        </li>
      </ul>
    </div>
  </template>
  
  <script setup>
  import { ref } from 'vue';
  import util from "@/util/index.js";
  import http from "@/api/index.js";
  import directive from "@/common/directive/outsideclick.js";
  
  const props = defineProps({
    config: {
      type: Object,
      default: ()=> ({})
    },
    fetchSuggestions: {
      type: Function,
      default:  null
    }
  });
  const {config} = props;

  const emit=defineEmits(['select']);
  
  const vOutClick = directive
  
  let [searchWord, suggestList, loading] = [ref(''), ref([]),  ref(false)]
  
  
 
  // input start
  function selectValue(group, item) {
    searchWord.value = item.value;
    emit('select', {...group,...item})
    setRecently(group, item)
    closeSuggestion()
    console.log('selectValue',group,item);
  }

  

  
 
  function outClick() {
    closeSuggestion()
  }
  // input end

  
  
  // tag end
  
  // suggestion start
  const getSuggestion = util.debounce(async () => {
    if(!searchWord.value) {
      suggestList.value = []
      return
    }
    loading.value = true
    const data = { key: searchWord.value || '' }
    if(props.fetchSuggestions){
      suggestList.value= await props.fetchSuggestions(data,getRecently())
      loading.value = false
      return
    }
    const res = await http.get(config.suggestionUrl, { data })
    suggestList.value = [getRecently()].concat(res).filter(item => item.list.length > 0)
    loading.value = false
  }, 300)
  
  const recentKey = computed(()=> `${config.name}_recently`)
  function setRecently(group, item) {
    const result = getRecently();
    if (result.list.length > 2) {
      result.list.pop();
    }
    if(result.list.findIndex(t => t.value === item.value) === -1) {
      result.list.push({
        type: group.type,
        label: item.label,
        value: item.value
      })
    }
    util.setStorage(recentKey.value, result)
  }
  function getRecently() {
    return util.getStorage(recentKey.value) || {
      typeText: 'Recently Search',
      list: []
    }
  }
  
  function closeSuggestion() {
    suggestList.value = []
  }
  </script>
  
  <style lang="scss" scoped>
  .lofty-input-suggestion {
    display: flex;
    border: 1px solid $gray-600;
    border-radius: $radius-small;
    position: relative;
    justify-content: space-between;
    align-items: center;
    flex: 1;
    transition: border-color .3s;
    min-height: 40px;
    padding: 2px 12px;
    &:hover {
      border-color: $color-theme;
    }
    @include media-600 {
      min-height: 40px;
    }
    .lofty-icon-search {
      color: #A8A8A8;
    }
    .lofty-input-tags {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      align-items: center;
      flex: 1;
      padding: 0 5px;
      .lofty-search-input {
        border: none;
        outline: 0;
        width: 100%;
        flex: 1;
        height: 33px;
        margin: 0;
        font-family: inherit;
        font-size: inherit;
        line-height: inherit;
        background: inherit;
        text-overflow: ellipsis;
        white-space: nowrap;
        padding: 0 5px;
        @include media-600 {
          font-size: 14px;
          height: 28px;
        }
        &:focus{
          border: none!important;
          outline: none!important;
          box-shadow: none;
        }
      }
      .lofty-search-input:focus:focus-visible {
        outline: none!important;
        border: none !important;
      }
    }
    .lofty-suggestion-list {
      position: absolute;
      width: calc(100% - 20px);
      background-color: #fff;
      top: calc(100% + 10px);
      left: 0;
      box-shadow: 0 4px 30px 0 rgba(0, 0, 0, 0.10);
      max-height: 300px;
      border: 1px solid #fff;
      overflow-y: auto;
      z-index: 5;
      padding: 10px;
      .lofty-suggestion-loading {
        text-align: center;
        padding: 0 10px;
        font-size: 16px;
        font-weight: 400;
        line-height: 30px;
      }
      .lofty-suggestion-type {
        padding: 0 10px;
        font-size: 14px;
        font-weight: 600;
        line-height: 40px;
        .lofty-suggestion-item {
          padding: 0 10px;
          list-style: none;
          font-size: 14px;
          font-weight: 400;
          line-height: 40px;
          color: #111;
          cursor: pointer;
          white-space: nowrap;
          text-overflow: ellipsis;
          overflow: hidden;
          &:hover {
            background: rgba(17, 17, 17, 0.05);
          }
        }
      }
    }
  }

  </style>