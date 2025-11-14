<template>
  <div>
    <div v-if="showTitle" class="lofty-detail-title">SIMILAR LISTINGS</div>
    <div class="lofty-listing">
      <house-card v-for="house in recommendList" :house="house" class="list-card"></house-card>
    </div>
  </div>
</template>

<script setup>
import houseFormat from "@/common/format/house-format.js";
import houseCard from "@/components/house-card/index.vue";
import http from "@/api/index.js";
import store from "./store.js";
import {getHouseOfficeStatus} from '@/common/mls-compliance.js'

const { id } = defineProps({ id: String });
const { listingId, sold } = store[id]
getRecommendList()
const recommendList = ref([])
const showTitle = ref(true)
async function getRecommendList() {
  const params = {
    pageSize: 4,
    detailId: listingId,
  }
  const res = await http.get(`/search/recommended-listings`, { data: params });
  if(res.status.code === 0) {
    if(res.data.listings?.length){
      const resOfficeStatus = await getHouseOfficeStatus(res.data, sold);
      res.data = {...res.data, ...resOfficeStatus}
    }
    recommendList.value = res.data.listings
    recommendList.value.forEach(houseFormat)
    showTitle.value = recommendList.value.length > 0
  }
}

</script>
<style lang="scss">
@use '../profile/house' as *;
</style>