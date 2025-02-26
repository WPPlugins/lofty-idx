<template>
  <div class="lofty-detail-info-content">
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
const { id } = defineProps({ id: String });
const { listingId } = store[id]
getRecommendList()
const recommendList = ref([])
const showTitle = ref(true)
async function getRecommendList() {
  const params = {
    pageSize: 3,
    detailId: listingId,
  }
  const res = await http.get(`/search/recommended-listings`, { data: params });
  if(res.status.code === 0) {
    recommendList.value = res.data.listings
    recommendList.value.forEach(houseFormat)
    showTitle.value = recommendList.value.length > 0
  }
}

</script>
<style scoped lang="scss">
@use '../profile/house' as *;
.list-card {
  width: calc((100% - 32px) / 3);
}
</style>