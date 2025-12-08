<template>
<div class="lofty-md-password">
  <Reset v-if="pageType === 1" />
  <Forget v-if="pageType === 2" />
</div>
</template>

<script setup>
import Reset from './reset.vue';
import Forget from './forget.vue';
import util from '@/util';

const params = util.getQueryParams();

const pageType =  params.siteId  && params.account && params.time ? 1 : 2;
// ?siteId=ksKSd6&account=kaidi.cai@lofty.com&time=tqHJwYXG4zXF0m



</script>

<style lang="scss" scoped>

</style>