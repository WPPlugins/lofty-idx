<template>
  <div class="lofty-listing-search" :class="{'two-line': twoLine}">
    <LocationSuggestion
        class="location-suggestion"
        v-model="condition.location"
        :config="locationConfig"
        :custom-tag="customTag"
        @removeCustomTag="removeMapTag"
    ></LocationSuggestion>
    <MobileFilter v-if="isMobile"
                  :condition="condition"
                  :mobileConfigs="mobileConfigs"
                  :uiConfig="uiConfig"
                  :isQuickSearch="isQuickSearch"
                  :counts="counts"></MobileFilter>
    <div v-else class="lofty-multi-filter">
      <component v-for="item in showConfigs"
                 v-model="condition[item.name]"
                 class="lofty-filter-block"
                 :show-default-label="true"
                 :fit-width="false"
                 :is="components[item.inputType]"
                 :uiConfig="uiConfig"
                 :config="item" outSide></component>
      <more-filter v-if="moreConfigs.length>0"
                   class="lofty-filter-block"
                   :moreConfigs="moreConfigs"
                   :uiConfig="uiConfig"
                   :condition="condition"></more-filter>
<!--      <button class="save-search lofty-btn" :disabled="disabledSaveSearchBtn" @click="saveSearch">-->
<!--        <span>Save Search</span>-->
<!--      </button>-->
    </div>
    <pop ref="popRef">
      <div class="save-search-pop-container">
        <div class="title">Save This Search</div>
        <label>Name This Search</label>
        <input v-model="searchName" @keyup.enter="handleSave" />
        <p class="lofty-btn btn" @click="handleSave">OK</p>
      </div>
    </pop>
  </div>
</template>
<script setup>
import util, { isMobile } from "@/util";
import http from '@/api'
import store from './store.js'
import checkLogin from "@/common/sign-log/index.js";
import components from '@/components/search-bar/index.js';
import MoreFilter from "@/components/search-bar/moreFilter.vue";
import MobileFilter from "./mobileFilter.vue";
import LocationSuggestion from "@/components/search-bar/suggestion.vue";
import Pop from "@/components/pop/index.vue"
const props = defineProps({
  id: String,
})
const {
  counts,
  currPage,
  pageSize,
  searchList,
  condition,
  formatCondition,
  listingSort,
  uiConfig,
  sold,
  zoom,
  address,
  mapSyncList,
  mapSyncType,
  removeMapTag,
  shortCodeConfig
} = store[props.id]

const isQuickSearch = computed(()=>{
  return shortCodeConfig.value.search_type === 'quick_search'
})
const twoLine = computed(()=>{
  return isQuickSearch.value && (shortCodeConfig.value.layout === 'two-line' || isMobile)
})
const [ configs, showConfigs, moreConfigs, mobileConfigs ] = [ref([]), ref([]), ref([]), ref([])]
const customTag = computed(()=>{
  if(mapSyncList.value) {
    if(mapSyncType.value === 'mapArea') {
      return ['Map Area']
    } else if(mapSyncType.value === 'polygon') {
      return ['Polygon Search']
    } else if(mapSyncType.value === 'radius') {
      return ['Radius Search']
    }
  }
  return []
})

const locationConfig = ref({})
async function init() {
  const res = await http.get('/search/center/conditions', { data: {isSold: sold.value}})
  res.data.configs.forEach(config => {
    let delLocationIndex = null
    config.conditions.forEach((con,index) => {
      // location put on main left
      if(con.name === 'location') {
        delLocationIndex = index
        locationConfig.value = con
      }
      if(con.inputType === 'suggestion' && !condition[con.name]) {
        condition[con.name] = {}
      }
      if(['multiSelect', 'singleSelect', 'keyWord'].includes(con.inputType) && !condition[con.name]) {
        condition[con.name] = []
      }
    })
    // delete location
    if(delLocationIndex !== null) {
      config.conditions.splice(delLocationIndex, 1)
    }
  })
  configs.value = res.data.configs.filter(item => item.conditions.length > 0)
  mobileConfigs.value = JSON.parse(JSON.stringify(configs.value))
  // 处理configs，拆解为直接展示的showConfigs(最多4个) 和 在more里面的moreConfigs
  let count = 0
  configs.value.forEach(group => {
    group.conditions.forEach(item => {
      if(count < 4 && ['singleSelect', 'multiSelect', 'inputBox', 'checkBox'].includes(item.inputType)) {
        showConfigs.value.push(item)
        count++
      }
    })
    group.conditions = group.conditions.filter(item => !showConfigs.value.some(show => show.name === item.name))
    if(group.conditions.length > 0){
      moreConfigs.value.push(group)
    }
  })
  if(isQuickSearch.value) {
    moreConfigs.value = []
    showConfigs.value = shortCodeConfig.value.quick_listing_filters || []
    mobileConfigs.value = shortCodeConfig.value.quick_listing_filters || []
  }
  watch(condition, () => {
    currPage.value = 1
    searchList()
  })
}
const popRef = useTemplateRef('popRef')
function saveSearch() {
  checkLogin(()=>{
    popRef.value.open()
  })
}
onMounted(()=>{
  init()
})

const disabledSaveSearchBtn = computed(() => {
  return Object.values(formatCondition()).length == 0;
});

let searchName = ref("");
async function handleSave() {
  let __searchName = searchName.value.trim();
  if (__searchName) {
    const params = {
      saveName: __searchName,
      searchCondition: JSON.stringify({
        condition: formatCondition(),
        uiConfig: uiConfig,
        address: address.value,
        listingSort: listingSort.value,
        currPage: currPage.value,
        pageSize: pageSize.value,
        zoom: zoom.value
      }),
    };
    try {
      const res = await http.post("/wp-plugin/save-search/saveSearch", {
        headers: { "Content-Type": "application/json" },
        data: params,
      });
      if(res.status.code === 0) {
        searchName.value = '';
        util.toast(res.data);
        popRef.value.close()
      }
    } catch (error) {
      console.error("save-search/saveSearch", error);
    }
  }
}


</script>

<style lang="scss">
@use "@/styles/media" as *;
.lofty-listing-search {
  display: flex;
  .lofty-multi-filter {
    display: flex;
    align-self: self-start;
    .lofty-mobile-filter {
      color: #111;
      border: 1px solid #dddddd;
      line-height: 38px;
      font-size: 14px;
      font-weight: 400;
      width: 80px;
      text-align: center;
    }
    .lofty-filter-block {
      height: 50px;
      box-sizing: border-box;
    }
  }
}
.lofty-mobile-filter-reset {
  padding: 15px 15px 0;
  display: flex;
  justify-content: space-between;
  font-size: 14px;
}
.location-suggestion {
  margin-right: 20px;
  flex: 1;
  @include media-600 {
    margin-right: 10px;
  }
  .lofty-input-tags {
    input {
      min-width: 220px;
    }
  }
}
.save-search {
  width: 150px;
  height: 50px;
  margin-left: 20px;
  &[disabled] {
    opacity: 0.8;
    cursor: not-allowed;
  }
}
.save-search-pop-container {
  width: 375px;
  min-height: 50px;
  background: white;
  padding: 70px 50px 60px;
  .title {
    font-family: "font-medium";
    font-size: 24px;
    margin-bottom: 25px;
    color: #202437;
    text-align: center;
  }
  label {
    font-size: 14px;
  }
  input {
    border: solid 1px #ebecf1;
    width: 100%;
    height: 40px;
    line-height: 16px;
    padding: 0 15px;
    font-size: 14px;
    margin-top: 10px;
    color: #202437;
    box-shadow: inset 0 2px 4px 0 rgba(0, 0, 0, 0.1);
  }
  .btn {
    font-size: 14px;
    margin-top: 20px;
    width: 100%;
    height: 40px;
    line-height: 40px;
    color: #ffffff;
    text-align: center;
    cursor: pointer;
    box-shadow: 0 2px 16px -3px #111d1f;
  }
}
.two-line {
  flex-wrap: wrap;
  .location-suggestion {
    width: 100%;
    margin-right: 0!important;
  }
  .lofty-multi-filter {
    width: 100%;
    margin-top: 10px;
    gap: 10px;
    .lofty-dropdown {
      flex: 1;
      margin-right: 0;
    }
  }
}
</style>