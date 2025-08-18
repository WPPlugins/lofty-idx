<template>
  <div v-show="!isMobile || !showMap || !hasMap" class="lofty-listing-top">
    <p v-if="counts === 0" class="lofty-page-title">0 Properties</p>
    <p v-else class="lofty-page-title">
      {{ countFormat }} {{ name }}
      <span v-if="address"> In {{address}}</span>
    </p>
    <Dropdown class="lofty-sort-filter" :top="40" :right="isMobile?'auto': 0" :left="isMobile? 0: 'auto'" :fit-width="false" :hideArrow="true">
      <span v-if="isMobile" class="lofty-current-filter">{{ sortName }} <i class="lofty_iconfont lofty-icon-sort_04"></i></span>
      <span v-else class="lofty-map-filter">
        <span style="color: #A8A8A8">Sort by</span>
        <span style="margin: 0 10px">{{ sortName }}</span>
        <i class="lofty_iconfont lofty-icon-sort_04"></i>
      </span>
      <template #menu>
        <ul class="lofty-sort-list">
          <li v-for="item of sortList" class="lofty-filter-item" @click="selectSort(item)">
            {{ item.label }}
            <i v-show="listingSort === item.value" class="lofty_iconfont lofty-icon-checked"></i>
          </li>
        </ul>
      </template>
    </Dropdown>

    <span v-if="!isMobile && hasMap" class="lofty-map-filter" @click="toggleMap">
      <span class="lofty-filter-name">{{ showMap ? 'Hide Map' : 'Show Map'}}</span>
      <i class="lofty_iconfont lofty-icon-map_01"></i>
    </span>

    <div v-if="isMobile && hasMap" class="lofty-map-mobile-btn" @click="toggleMap">
      <i class="lofty_iconfont lofty-icon-map_01"></i>
      <span>Map</span>
    </div>

  </div>
</template>

<script setup>
import store from './store.js'
import Dropdown from '@/components/dropdown/index.vue'
import { isMobile } from "@/util";
const props = defineProps({ id: String })
const {
  counts,
  listingSort,
  currPage,
  searchType,
  searchList,
  hasMap,
  showMap,
  address,
  sold,
  toggleMap,
  toggleClass
} = store[props.id]
const countFormat = computed(() => {
  if(!counts.value){
    return '0'
  }
  return counts.value.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
})
const name = computed(() => {
  if (searchType.value === 'sold') {
    return counts.value === 1 ? 'Sold Property Available' : 'Sold Properties Available'
  } else if (searchType.value === 'For Rent') {
    return counts.value === 1 ? 'Property ForRent' : 'Properties For Rent'
  } else if (searchType.value === 'For Sale') {
    return counts.value === 1 ? 'Property ForSale' : 'Properties For Sale'
  } else if (searchType.value === 'neighborhood') {
    return counts.value === 1 ? 'Property AvailableNearby' : 'Properties AvailableNearby'
  }
  return 'Properties Available'
})
const sortList = computed(()=>{
 return sold.value ? soldList.value : normalList.value
})
const normalList = ref([
  {value: 'RELEVANCE', label: 'Default'},
  {value: 'PRICE_DESC', label: 'Price-High To Low'},
  {value: 'PRICE_ASC', label: 'Price-Low To High'},
  {value: 'MLS_LIST_DATE_L_DESC', label: 'Newest Listings'},
  {value: 'BEDROOMS_DESC', label: 'Beds (Most)'},
  {value: 'BATHS_DESC', label: 'Baths (Most)'},
  {value: 'BUILT_YEAR_DESC', label: 'Year Built (Newest)'},
  {value: 'SQFT_DESC', label: 'Square Feet (Biggest)'}
])
const soldList = ref([
  {value: 'RELEVANCE', label: 'Default'},
  {value: 'MLS_LIST_DATE_L_DESC', label: 'Most Recent'},
  {value: 'PRICE_DESC', label: 'Price-Highest'},
  {value: 'PRICE_ASC', label: 'Price-Lowest'},
  {value: 'BEDROOMS_DESC', label: 'Beds (Most)'},
  {value: 'BATHS_DESC', label: 'Baths (Most)'},
  {value: 'BUILT_YEAR_DESC', label: 'Year Built (Newest)'}
])
const sortName = computed(()=>{
  return sortList.value.find(item => item.value === listingSort.value)?.label
})
function selectSort(item) {
  if(listingSort.value === item.value) return
  listingSort.value = item.value
  currPage.value = 1
  searchList()
}

onMounted(()=>{
  toggleClass()
})
</script>

<style lang="scss">
.lofty-listing-top {
  display: flex;
  margin-top: 20px;
  align-items: center;
  position: relative;
  flex-wrap: wrap;
  @include media-600 {
   flex-direction: column;
   align-items: flex-start;
   gap: 10px;
   margin-top: 20px;
   margin-bottom: 15px;
   .lofty-sort-filter {
      margin-left: 0 !important;
   }
  }

  .lofty-page-title {
    color: #111111;
    font-size: 20px;
    font-family: var(--lofty-font-bold);
    line-height: 30px;
    text-align: left;
    @include media-600 {
      font-size: 14px;
      line-height: 20px;
    }
  }

  .lofty-sort-filter {
    color: #191919;
    cursor: pointer;
    margin-left: auto;

    .lofty-current-filter {
      font-size: 14px;
      font-weight: 400;
      line-height: 17px;
      @include media-600 {
        i{
          font-size: 12px;
        }
        
      }
    }

    .lofty-sort-list {
      min-width: 180px;
      .lofty-filter-item {
        padding: 0 10px;
        font-size: 14px;
        font-weight: 400;
        line-height: 44px;
        text-align: left;
        color: #111111;
        cursor: pointer;
        display: flex;
        .lofty-icon-checked {
          margin-left: auto;
        }

        &:hover {
          background: rgba(17, 17, 17, 0.05);
        }
      }
    }

    .lofty-icon-arrow-down {
      float: none;
    }
  }

  .lofty-map-filter {
    padding: 8px 15px;
    margin-left: 10px;
    font-size: 14px;
    font-weight: 400;
    line-height: 17px;
    border: solid 1px rgb(218, 218, 218, 0.5);
    cursor: pointer;
    .lofty-filter-name {
      color: #191919;
      margin-right: 6px;
    }
    &:hover {
      border-color: #111;
    }
  }

  .lofty-map-mobile-btn {
    position: fixed;
    bottom: 30px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    align-items: center;
    border-radius: 25px;
    padding: 8px 20px;
    background: #fff;
    font-family: var(--lofty-font-regular);
    box-shadow: 0 10px 15px 0 #1919181A;
    z-index: 100;
    font-size: 14px;
    .lofty-icon-map_01 {
      margin-right: 10px;
    }
  }
}

</style>