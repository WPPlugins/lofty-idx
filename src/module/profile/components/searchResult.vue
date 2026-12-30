<template>
  <div class="search-result-container" ref="result">
    <div class="search-title">
      <span>
        {{search.alertName}}
        <i class="lofty_iconfont lofty-icon-delete" @click="deleteSearch"></i>
      </span>
      <span class="search-date">{{ createTime }}</span>
      <Select class="alert-select" v-model="search.alertFrequency" :list="frequencyList" size="small">
        <template v-slot:label="{ label }">
          <span class="mail-label">Property Alert
            <span class="mail-value">{{label}}</span>
          </span>
        </template>
      </Select>
    </div>
    <div class="search-tag-list" ref="tagRef">
      <div v-for="(tag, index) in tagList" v-show="index < hideCount" class="tag">
        <label>{{tag.label}}</label>
        <span class="value">{{tag.value}}</span>
      </div>
      <div v-if="showTagArrow" class="tag" @click="toggleHideCount">
        <span :class="['value', 'lofty_iconfont', showAllTags ? 'lofty-icon-arrow_08_up': 'lofty-icon-arrow_08_down']"></span>
      </div>
    </div>
    <div class="lofty-listing">
      <template v-if="loading">
        <house-skeleton v-for="i in pageSize" class="list-card"></house-skeleton>
      </template>
      <house-card v-for="house in houseList" class="list-card" :house="house"></house-card>
    </div>
    <div class="view-all-listing" @click="goToListing">
      View All Matched {{ numberFormat(counts) || 0 }} Listings
    </div>
  </div>
</template>

<script setup>
import HouseCard from "@/components/house-card/index.vue";
import HouseSkeleton from "./houseSkeleton.vue";
import Select from "@/components/select/index.vue";
import http from "@/api/index.js";
import houseFormat from "@/common/format/house-format.js";
import numberFormat from "@/common/format/number-format.js";
import util, { isMobile } from "@/util/index.js";
import { useConfirm } from '@/hooks/useConfirm.js';
import dateFormat from '@/common/format/date-format.js';
import { getHouseOfficeStatus } from '@/common/mls-compliance.js';

const { search } = defineProps({search: Object})
const createTime = dateFormat('MM/dd/yyyy', new Date(search.createTime))
const emits = defineEmits(['refresh'])

const searchParams = JSON.parse(search.searchCondition)
let searchCondition = searchParams.origin.condition
if (typeof searchCondition === 'object') {
  searchCondition = JSON.stringify(searchCondition)
}
const pageSize = getPageSize()
function getPageSize() {
  if(isMobile) {
    return 4
  } else {
    const width = window.innerWidth
    if(width > 1480) {
      return 4
    } else if(width > 900) {
      return 3
    }
  }
}
const result = useTemplateRef('result')
const observer = new IntersectionObserver((entries, observer) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      searchHouse();
      observer.unobserve(entry.target);
    }
  });
}, {
  threshold: 0.3
});
onMounted(()=>{
  observer.observe(result.value)
})

const tagList = ref([])
getTags()
async function getTags() {
  const data = {
    action: 'lofty_idx_api',
    condition: searchCondition,
    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone
  }
  if(searchParams.origin.rect) {
    data.rect = searchParams.origin.rect
  }
  const res = await http.get('/save-search/tags', { data })
  if(res.data.data) {
    const list = res.data.data.split(';')
    tagList.value = list.map(item => {
      const arr = item.split(':')
      return {
        label: arr[1] ? (arr[0]+':'): '',
        value: arr[1] || arr[0]
      }
    })
    calcHideCount()
  }
}
const hideCount = ref(999)
const showTagArrow = ref(false)
const showAllTags = ref(true)
const tagRef = useTemplateRef('tagRef')
function calcHideCount() {
  hideCount.value = tagList.value.length
  calcCount()
  function calcCount() {
    nextTick(() => {
      if (tagRef.value && tagRef.value.scrollHeight > 50) {
        hideCount.value--;
        calcCount();
        showTagArrow.value = true
        showAllTags.value = false
      }
    });
  }
}

function toggleHideCount() {
  if(showAllTags.value) {
    calcHideCount()
  } else {
    hideCount.value = tagList.value.length
    showAllTags.value = true
  }
}

const houseList = ref([])
const counts = ref(0)
const loading = ref(true)
async function searchHouse() {
  const options = {
    action: 'lofty_idx_api',
    data: {
      ...searchParams.origin,
      condition: searchCondition
    }
  }
  const res = await http.get('/search/realTimeListings', options)
  loading.value = false
  counts.value = res.data.counts
  if(res.data.listings?.length){
    const resOfficeStatus = await getHouseOfficeStatus(res.data, false);
    res.data = {...res.data, ...resOfficeStatus}
  }
  const list = res.data.listings.slice(0, pageSize)
  list.forEach(item => houseFormat(item))
  houseList.value = list
}

const { confirm } = useConfirm()
function deleteSearch() {
  confirm({
    title: 'Delete Saved Search',
    content: 'Are you sure to delete this alert ?',
    onConfirm: async ()=> {
      const res = await http.post(`/save-search/delete?saveSearchId=${search.id}`, {})
      if(res.status.code === 0) {
        emits('refresh')
      }
    },
  })
}
function goToListing() {
  const { origin } = searchParams
  delete origin.wordpressSiteId
  let url = '/listing/?pageKey=search'
  for(let key in origin) {
    if(typeof origin[key] === 'object') {
      url+=`&${key}=${encodeURIComponent(JSON.stringify(origin[key]))}`
    } else {
      url+=`&${key}=${encodeURIComponent(origin[key])}`
    }
  }
  let condition = JSON.parse(searchCondition)
  if(condition.location) {
    if(condition.location.mapRadius) {
      url+=`&mapRadius=${encodeURIComponent(JSON.stringify(condition.location.mapRadius))}`
    }
  }
  const a = document.createElement('a')
  a.href = url
  a.target = '_blank';
  a.rel = 'noopener';
  document.body.appendChild(a)
  a.click()
  document.body.removeChild(a)
}

const frequencyList = [
  {label: 'Instantly', value: 0},
  {label: 'Daily', value: 1},
  {label: 'Weekly', value: 7},
  {label: 'Biweekly', value: 14},
  {label: 'Monthly', value: 28}
]
watch(()=> search.alertFrequency, changeFrequency)
async function changeFrequency() {
  const res = await http.post('/save-search/updateSnapshot', {
    data: {
      snapshotId: search.id,
      frequency: search.alertFrequency
    }
  })
  if(res.status.code === 0) {
    util.toast('Update Successfully', 3000)
  }
}
</script>
<style lang="scss">
@use "../house" as *;
.search-result-container {
  border-bottom: rgba(218, 218, 218, 1) solid 1px;
  padding-bottom: 60px;
  margin-bottom: 60px;
  @include media-600 {
    padding-bottom: 30px;
    margin-bottom: 30px;
  }
  .search-title {
    display: flex;
    align-items: center;
    color: rgba(25, 25, 25, 1);
    font-size: 18px;
    font-family: var(--lofty-font-bold);
    .lofty-icon-delete {
      display: inline-block;
      text-align: center;
      line-height: 24px;
      margin-left: 6px;
      width: 24px;
      height: 24px;
      cursor: pointer;
      &:hover {
        color: rgba(240, 69, 76, 1);
        background: rgba(218, 218, 218, 0.3);
      }
    }
    .search-date {
      margin-left: auto;
      color: rgba(168, 168, 168, 1);
      font-family: var(--lofty-font-regular);
      font-size: 14px;
    }
    .alert-select {
      margin-left: 20px;
      .mail-label {
        font-size: 14px;
        font-family: var(--lofty-font-mon-regular);
        color: rgba(168, 168, 168, 1);
        font-weight: 500;
      }
      .mail-value {
        font-size: 14px;
        font-family: var(--lofty-font-mon-medium);
        font-weight: 500;
        color: rgb(25,25,25);
        margin: 0 6px;
      }
    }
  }
}
.search-tag-list {
  margin-top: 30px;
  margin-bottom: 20px;
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
  @include media-600 {
    margin-top: 15px;
    margin-bottom: 10px;
  }
  .tag {
    padding: 6px 8px;
    background: rgba(121, 126, 139, 0.1);
    font-size: 14px;
    label {
      color: rgba(80, 80, 80, 1);
      font-family: var(--lofty-font-regular);
    }
    .value {
      font-family: var(--lofty-font-bold);
      color: rgba(25, 25, 25, 1);
      font-weight: 700;
    }
  }
}
.view-all-listing {
  margin: 40px auto 0;
  width: 400px;
  height: 50px;
  cursor: pointer;
  border: solid 1px rgba(17, 17, 17, 1);
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: var(--lofty-font-mon-regular);
  font-size: 16px;
  &:hover {
    background: rgba(0, 0, 0, 0.1);
  }
  @include media-600 {
    margin: 20px auto 0;
    width: 100%;
  }
}
.search-result-container:last-child {
  border-bottom: none;
}
</style>