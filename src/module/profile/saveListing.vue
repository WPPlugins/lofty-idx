<template>
  <div>
    <div class="lofty-detail-title">
      <span v-if="counts" style="margin-right: 10px">{{ counts }}</span>SAVED LISTING{{counts > 1?'S':''}}
    </div>
    <div class="save-result">
      <Loading :loading="loading"></Loading>
      <div v-if="list.length === 0 && !loading" class="no-favorite-listing">
        <img :src="empty" width="240" height="240" alt="">
        <div class="tip">You don’t have any saved listings yet</div>
        <div class="desc">Simply browse our website and add properties to your favorites list. Collect more!</div>
        <div class="get-start" @click="getStart">Let's get started!</div>
      </div>
      <div class="lofty-listing">
        <house-card v-for="house in list" :house="house" class="list-card" @refresh="refresh">
          <template #inner>
            <rate-note :house="house"></rate-note>
          </template>
        </house-card>
      </div>
    </div>
    <StandardPage v-if="totalPage>1 && !loading"
                  :totalPage="totalPage"
                  @pageChange="pageChange"
                  :pageNum="pageIndex"
                  :pageSize="pageSize"
                  :noScroll="true"
    ></StandardPage>
    <template v-if="showRecommend">
      <div class="lofty-detail-title recommend-title">RECOMMEND LISTINGS FOR YOU</div>
      <div class="lofty-listing">
        <house-card v-for="house in recommendList" :house="house" class="list-card" @refresh="refresh"></house-card>
      </div>
    </template>
  </div>
</template>

<script setup>
import Image from '@/static/no-favority-yet.png'
import houseFormat from "@/common/format/house-format.js";
import houseCard from "@/components/house-card/index.vue";
import rateNote from './components/rateNote.vue';
import StandardPage from '@/components/pagination/standard.vue';
import Loading from '@/components/loading/index.vue';
import http from '@/api'
import { isMobile } from "@/util/index.js";
import {getHouseOfficeStatus} from '@/common/mls-compliance.js'

const empty = LoftyIdxUtils.static_url(Image)
function getPageSize() {
  if(isMobile) {
    return 5
  } else {
    const width = window.innerWidth
    if(width > 1480) {
      return 8
    } else if(width > 900) {
      return 6
    }
  }
}
const list = ref([])
const pageIndex = ref(1)
const pageSize = ref(getPageSize())
const totalPage = ref(1)
const counts = ref(0)
const loading = ref(true);
const model = defineModel();
getList();
async function getList() {
  loading.value = true
  const options = {
    data: { pageIndex: pageIndex.value, pageSize: pageSize.value },
    headers: {}
  }
  if (model.value) {
    options.headers.trackingpagekey = 'profile'
    model.value = false
  }
  const res = await http.get(`/lead/profile/favorite-listing/list`, options);
  loading.value = false
  if (res.status.code === 0) {
    if(res.data.listings?.length){
      const resOfficeStatus = await getHouseOfficeStatus(res.data, false);
      res.data = {...res.data, ...resOfficeStatus}
    }
    list.value = res.data.listings
    list.value.forEach(houseFormat)
    totalPage.value = res.data.totalPage
    counts.value = res.data.counts
    if (pageIndex.value === 1) {
      showRecommend.value = list.value.length > 0
      showRecommend.value && getRecommendList()
    }
  }
}
const showRecommend = ref(false)
const recommendList = ref([])
async function getRecommendList() {
  const params = {
    pageSize: isMobile ? 4 : (getPageSize() / 2),
    detailId: list.value[0].id,
  }
  const res = await http.get(`/search/recommended-listings`, { data: params });
  if(res.status.code === 0) {
    if(res.data.listings?.length){
      const resOfficeStatus = await getHouseOfficeStatus(res.data, false);
      res.data = {...res.data, ...resOfficeStatus}
    }
    recommendList.value = res.data.listings
    recommendList.value.forEach(houseFormat)
  }
}

function refresh() {
  pageIndex.value = 1
  getList()
}

function pageChange(data) {
  pageIndex.value = data.page
  getList()
}

function getStart() {
  const a = document.createElement('a')
  a.href = `/listing/?pageKey=search`
  document.body.appendChild(a)
  a.click()
  document.body.removeChild(a)
}
</script>
<style lang="scss">
@use './house' as *;
.save-result {
  min-height: 300px;
  position: relative;
}
.recommend-title {
  margin-top: 80px;
  @include media-600 {
    margin-top: 40px;
  }
}
</style>