<template>
  <div class="lofty-house-item">
    <img class="house-skeleton" :src="skeletonImage" alt="">
  </div>
</template>

<script setup>
import skeletonImage from '@/static/house-skeleton.png';
</script>
<style lang="scss" scoped>
img.house-skeleton {
  width: 100%;
}
</style>