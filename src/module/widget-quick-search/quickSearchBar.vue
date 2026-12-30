<template>
  <div class="lofty-listing-search" :class="{'two-line': twoLine}">
    <LocationSuggestion
        class="location-suggestion"
        v-model="condition.location"
        :config="locationConfig"
    ></LocationSuggestion>
    <MobileFilter v-if="isMobile"
                  :condition="condition"
                  :mobileConfigs="mobileConfigs"
                  :isQuickSearch="true">
      <button class="lofty-btn" @click="search">Search</button>
    </MobileFilter>
    <div v-else  class="lofty-multi-filter">
      <component v-for="item in showConfigs"
                 v-model="condition[item.name]"
                 class="lofty-filter-block"
                 :show-default-label="true"
                 :fit-width="false"
                 :is="components[item.inputType]"
                 :config="item"
                 outSide></component>
      <button class="lofty-btn" @click="search">Search</button>
    </div>
  </div>
</template>
<script setup>
import { isMobile } from "@/util";
import http from '@/api'
import store from './store.js'
import MobileFilter from "../listing/mobileFilter.vue";
import LocationSuggestion from "@/components/search-bar/suggestion.vue";
import components from "@/components/search-bar/index.js";
const props = defineProps({
  id: String,
})
const {
  condition,
  config
} = store[props.id]

console.log('quick-search-config', config)
const twoLine = computed(()=>config.layout === 'two-line' || isMobile)
const [showConfigs, mobileConfigs, locationConfig ] = [ref([]), ref([]), ref({})]
const { quick_listing_filters } = config
const list = [];
async function init() {
  const res = await http.get('/search/center/conditions', { data: {isSold: false}})
  res.data.configs.forEach(config => {
    config.conditions.forEach(con => {
      // location put on main left
      if(con.name === 'location') {
        locationConfig.value = con
      }
      if(quick_listing_filters.includes(con.name)) {
        list.push(con);
        if(['multiSelect', 'singleSelect'].includes(con.inputType) && !condition[con.name]) {
          condition[con.name] = []
        }
      }
    })
  })
  showConfigs.value = list
  mobileConfigs.value = list
}

function search() {
  const a = document.createElement('a')
  a.href = `/listing/?pageKey=search&condition=${encodeURIComponent(JSON.stringify(condition))}`
  if(config.featureListingName) {
    a.href = `/listing/?pageKey=search&featureListingName=${config.featureListingName}&condition=${encodeURIComponent(JSON.stringify(condition))}`
  }
  a.target = isMobile ? '_self' : '_blank';
  a.rel = 'noopener';
  document.body.appendChild(a)
  a.click()
  document.body.removeChild(a)
}
onMounted(()=>{
  init()
})
</script>

<style lang="scss">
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
.location-suggestion {
  margin-right: 20px;
  flex: 1;
  height: 50px;
  @include media-600 {
    margin-right: 10px;
    height: 40px;
  }
  .lofty-input-tags {
    input {
      min-width: 220px;
    }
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
#lofty-widget-quick-search-app {
  .lofty-multi-select-box {
    .lofty-menu.isOpen {
      width: 100%;
      min-width: 240px;
  }
 }
}
</style>
