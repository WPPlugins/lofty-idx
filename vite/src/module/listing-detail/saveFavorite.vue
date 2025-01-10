<template>
  <div class="lofty-btn-item lofty-save" @click="toggleHeartStatus">
    <i class="lofty_iconfont" :class="collectStatus?'icon-heart-fill':'icon-heart'"></i>
    <span>Save</span>
  </div>
</template>

<script setup>
import store from './store.js'
import http from '@/api'
import checkLogin from "@/common/sign-log/index.js";
const props = defineProps({ id: String })
const {
  collectStatus,
  listingId
} = store[props.id]
async function toggleHeartStatus() {
  checkLogin(async ()=>{
    const data = {
      listingId,
      status: collectStatus.value ? 2 : 1
    }
    const res = await http.get('/listing/listingCollect', { data })
    if(res.status.code === 0) {
      collectStatus.value = !collectStatus.value
    }
  })
}
</script>