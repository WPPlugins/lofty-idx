<template>
  <div>
    <div class="lofty-detail-title">SAVED SEARCHES</div>
    <div style="min-height: 300px; position: relative;">
      <Loading :loading="loading"></Loading>
      <div v-if="list.length === 0 && !loading" class="no-favorite-listing">
        <img :src="empty" width="240" height="240" alt="">
        <div class="tip">You don’t have any saved searches yet.</div>
        <div class="desc">Easily add saved searches and we'll send you new properties once they become available.</div>
        <div class="get-start" @click="getStart">Let's get started!</div>
      </div>
      <div class="search-list">
        <SearchResult v-for="search in list" :search="search" @refresh="getList"></SearchResult>
      </div>
      <StandardPage v-if="totalPage>1"
                    :totalPage="totalPage"
                    @pageChange="pageChange"
                    :pageNum="pageIndex"
                    :pageSize="10"
                    :noScroll="true"
      ></StandardPage>
    </div>
  </div>
</template>

<script setup>
import Image from '@/static/no-saved-search-yet.png'
import SearchResult from './components/searchResult.vue';
import http from "@/api/index.js";
import StandardPage from "@/components/pagination/standard.vue";
import Loading from "@/components/loading/index.vue";
const empty = LoftyIdxUtils.static_url(Image);

const pageIndex = ref(1)
const list = ref([])
const loading = ref(true);
const totalPage = ref(1)
getList();
async function getList() {
  loading.value = true
  const params = { pageIndex: pageIndex.value, pageSize: 10, leadType: 2 }
  const res = await http.get(`/save-search/list`, { data: params });
  totalPage.value = res.data.totalPage
  list.value = res.data.searchList || []
  loading.value = false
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
.no-favorite-listing {
  margin-bottom: 20px;
}
</style>