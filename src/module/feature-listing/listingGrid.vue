<template>
  <div class="lofty-feature-listing-grid">
    <div class="lofty-grid-house-list">
      <house-grid :style="houseStyle"  v-for="house in list" :house="house" :key="house.id"></house-grid>
    </div>
    <div v-if="showMore" class="lofty-more" @click="moreClick">
      {{ moreText }}
    </div>
  </div>
</template>

<script setup>
import store from './store.js';
import HouseGrid from './houseGrid.vue';
import { isMobile } from "@/util/index.js";
const { id } = defineProps({ id: String })
const { list, showMore, moreText, moreClick } = store[id]

const houseStyle = computed(()=>{
  if(!isMobile) {
    return {
      width: list.value.length === 4 ? '50%' : '33.33%',
      'flex-grow': 1
    }
  }
})
</script>
<style lang="scss">
.lofty-grid-house-list {
  display: flex;
  flex-wrap: wrap;
  font-size: 0;
}
.lofty-more {
  margin: 40px auto;
  min-width: 200px;
  width: fit-content;
  padding: 0 20px;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  border: solid 1px #111;
  font-family: var(--lofty-font-regular);
  @include media-600 {
    margin-top: 20px;
  }
  &:hover {
    background-color: rgba(0, 0, 0, 0.1);
  }
}
</style>