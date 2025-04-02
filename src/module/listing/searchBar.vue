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
                  :counts="counts"
                  @saveSearch="saveSearch"
                  ></MobileFilter>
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
      <button v-if="!isQuickSearch && !sold" class="save-search lofty-btn" :disabled="disabledSaveSearchBtn" @click="saveSearch">
        <span>Save Search</span>
      </button>
    </div>
    <pop ref="popRef" class="save-search-pop">
      <div class="save-search-pop-container">
        <div class="title">SAVE THIS SEARCH</div>
        <div class="save-search-pop-content">
          <div class="label">Name This Search</div>
          <input v-model="searchName" placeholder="Type Something"/>
          <div class="label mt20">Property Alert</div>
          <Select class="mt20" v-model="mailFrequency" :list="mailList"/>
        </div>
        <div class="save-search-footer">
          <div class="footer-cancel" @click="close">Cancel</div>
          <div class="footer-save lofty-btn" @click="handleSave">Save</div>
        </div>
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
import Select from "@/components/select/index.vue";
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
  formatLocation,
  polygonPath,
  getRect,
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

const locationConfig = ref({});
const quick_listing_filters = shortCodeConfig.value.quick_listing_filters || [];
const quickSearchConfigs = []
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
      if(quick_listing_filters.includes(con.name)) {
        quickSearchConfigs.push(con)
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
    showConfigs.value = quickSearchConfigs
    mobileConfigs.value = quickSearchConfigs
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
  return Object.values(formatCondition()).length === 0 && !mapSyncType.value;
});

const searchName = ref("");
const mailFrequency = ref(7)
const mailList = [
  {label: 'Instantly', value: 0},
  {label: 'Daily', value: 1},
  {label: 'Weekly', value: 7},
  {label: 'Biweekly', value: 14},
  {label: 'Monthly', value: 28}
]
async function handleSave() {
  let __searchName = searchName.value.trim();
  if (__searchName) {
    const searchCondition = {
      condition: formatCondition(),
      uiConfig: uiConfig,
      address: address.value,
      listingSort: listingSort.value,
      currPage: currPage.value,
      pageSize: pageSize.value,
      zoom: zoom.value,
      timezone: util.getTimeZone()
    }
    if(mapSyncType.value === 'polygon') {
      searchCondition.polygonPath = polygonPath.value
    }
    if(mapSyncType.value === 'mapArea') {
      const rect = getRect()
      const posArr = rect.split(',')
      searchCondition.rect = rect
      let mapPathArr = [
        { lat: posArr[0], lng: posArr[1] },
        { lat: posArr[0], lng: posArr[3] },
        { lat: posArr[2], lng: posArr[3] },
        { lat: posArr[2], lng: posArr[1] }
      ];
      mapPathArr = mapPathArr.map(o => JSON.stringify(o));
      searchCondition.condition.location = {
        mapPath: mapPathArr
      }
    }
    formatLocation(searchCondition)
    console.log('searchCondition', searchCondition)
    const params = {
      saveName: __searchName,
      searchCondition: JSON.stringify(searchCondition),
      mailFrequency: mailFrequency.value
    };
    try {
      const res = await http.post("/wp-plugin/save-search/saveSearch", {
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
function close() {
  popRef.value.close()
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
  width: 500px;
  min-height: 50px;
  background: white;
  @include media-600 {
    width: 100vw;
  }
  .title {
    font-family: 'font-bold';
    font-size: 16px;
    line-height: 26px;
    color: rgb(25,25,25);
    border-bottom: solid 1px rgba(218, 218, 218, 0.5);
    height: 50px;
    padding-left: 20px;
    display: flex;
    align-items: center;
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
.save-search-pop-content {
  padding: 20px 30px;
  border-bottom: solid 1px rgba(218, 218, 218, 0.5);
  div.label {
    font-size: 14px;
  }
  input {
    border: solid 1px #DADADA;
    width: 100%;
    height: 40px;
    line-height: 16px;
    padding: 0 15px;
    border-radius: 0;
    outline: none;
    font-size: 14px;
    margin-top: 16px;
    color: #202437;
    &:focus {
      border-color: rgba(17, 17, 17, 1);
    }
  }
}
.save-search-footer {
  padding: 20px 30px;
  display: flex;
  align-items: center;
  > div {
    cursor: pointer;
  }
  .footer-cancel {
    margin-left: auto;
    width: 100px;
    color: rgba(168, 168, 168, 1);
  }
  .footer-save {
    width: 100px;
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
.save-search-pop {
  .lofty-icon-close {
    top: 15px;
  }
}
</style>