<template>
  <div>
    <div v-if="isMobile" class="lofty-logout-button" @click="logout">
        <i class="lofty_iconfont lofty-icon-map_01"></i>
        <span>Logout</span>
    </div>
    <Tabs v-model="componentName" :tabs="tabs">
      <span v-if="!isMobile" class="lofty-logout-button" @click="logout">
        <i class="lofty_iconfont lofty-icon-export"></i>
        <span>Logout</span>
      </span>
    </Tabs>
    <component :is="config[componentName]"
               @refresh="refresh"
               :key="componentKey"
               v-model="isFirstView"
    ></component>
  </div>
</template>

<script setup>
import Tabs from '@/components/tabs/index.vue';
import SaveListing from './saveListing.vue';
import SaveSearch from './saveSearch.vue';
import Account from './account.vue';
import http from "@/api/index.js";
import { isMobile } from "@/util/index.js";
import { userState } from "@/common/sign-log/user";
const componentName = ref('SaveListing');
const config = {
  SaveListing,
  SaveSearch,
  Account
}
const tabs = [
  {label: 'Saved Listings', value: 'SaveListing'},
  {label: 'Saved Searches', value: 'SaveSearch'},
  {label: 'Account', value: 'Account'},
]

function logout() {
  http.get('/lofty-logout').then(res => {
    if(res.data) {
      window.location.reload()
    }
  })
}
const componentKey = ref(1)
const isFirstView = ref(true)
function refresh() {
  userState.getCommonInfo().then(()=>{
    componentKey.value = Date.now()
  })
}
</script>
<style lang="scss">
.lofty-logout-button {
  display: flex;
  align-items: center;
  padding: 0 15px;
  font-size: 14px;
  font-weight: 400;
  border: solid 1px rgba(218, 218, 218, 0.5);
  cursor: pointer;
  height: 30px;
  width: 100px;
  margin-left: auto;
  @include media-600 {
    margin: 20px 0;
  }
  span {
    color: #191919;
    margin-left: 6px;
  }
  .lofty_iconfont {
    font-size: 14px;
  }
  &:hover {
    border-color: #111;
  }
}
</style>