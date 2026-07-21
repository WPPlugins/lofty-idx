<template>
  <div class="house-rate-note" :style="{display: isNoted ? 'block' : 'flex'}">
    <div v-if="house.leadListingRating" class="rate-star-wrap">
      <rate-star v-model="house.leadListingRating" size="12" gap="5"></rate-star>
    </div>
    <Dropdown v-else :left="0" :top="24" hide-arrow trigger="hover" :fit-width="false">
      <span class="rating-button">
        <i class="lofty_iconfont lofty-icon-star"></i>
        <span>Rating</span>
      </span>
      <template #menu>
        <div class="rating-panel">
          <div class="rating-panel-title">Rating</div>
          <rate-star v-model="house.leadListingRating"></rate-star>
        </div>
      </template>
    </Dropdown>

    <div class="rating-button" @click="openPop" :style="{marginTop: isNoted ? '6px':'0'}">
      <i v-if="!isNoted" class="lofty_iconfont lofty-icon-blog_01"></i>
      <span v-if="!isNoted">Note</span>
      <span v-else>
        <span>Noted：</span>
        <span>{{house.leadListingNote}}</span>
      </span>
    </div>
  </div>
</template>

<script setup>
import http from '@/api'
import RateStar from '@/components/rate-star/index.vue';
import Dropdown from '@/components/dropdown/index.vue';
import NotePop from './notePop.vue'
import PopMgr from '@/components/pop/popMgr.js'
const { house } = defineProps({house: Object})

const isNoted = computed(()=> !!house.leadListingNote)
function openPop() {
  let ins;
  ins = PopMgr.create(NotePop, {
    house,
    isView: isNoted.value,
    onClose: () => ins?.unMountSelf(),
  })
}
watch(()=>house.leadListingRating, update)
async function update() {
  const data = {
    listingId: house.id,
    note: house.leadListingNote
  }
  if(house.leadListingRating) {
    data.rating = String(house.leadListingRating)
  }
  await http.post('/lead/operate/rating/update', { data })
}
</script>
<style lang="scss">
.house-rate-note {
  position: absolute;
  left: 10px;
  bottom: 10px;
  gap: 5px;
  width: 84%;
  .rate-star-wrap {
    height: 20px;
    line-height: 20px;
    padding: 0 5px 0 10px;
    background: rgba(25, 25, 25, 1);
    width: fit-content;
  }
  .rating-button {
    display: flex;
    align-items: center;
    cursor: pointer;
    position: relative;
    color: #fff;
    background: rgba(25, 25, 25, 1);
    padding: 1px 8px;
    font-size: 12px;
    height: 20px;
    width: fit-content;
    max-width: 100%;
    span {
      text-overflow: ellipsis;
      overflow: hidden;
      white-space: nowrap;
      width: fit-content;
      max-width: 100%;
    }
    &:after {
      content: '';
      position: absolute;
      width: 100%;
      height: 100%;
      background: rgba(255, 255, 255, 0.1);
      left: 0;
      top: 0;
      display: none;
    }
    &:hover {
      &:after {
        display: block;
      }
    }
    .lofty_iconfont {
      font-size: 12px;
      margin-right: 4px;
      &.lofty-icon-star{
        color: #fff;
      }
    }
  }
  .rating-panel {
    width: 164px;
    height: 80px;
    padding: 10px;
    background: #fff;
    .rating-panel-title {
      margin-bottom: 20px;
      font-size: 15px;
    }
  }
}
</style>