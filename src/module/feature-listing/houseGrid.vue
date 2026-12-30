<template>
  <div class="lofty-house-card-grid">
    <div class="lofty-house-img-grid">
      <a target="_blank" rel="noopener" :href="house.detailUrl">
        <img loading="lazy" :sizes="FEATURE_IMG_SIZES" :srcset="imgSrcset(house.previewPicture)" :src="resizeImg(house.previewPicture)" :alt="house.address">
        <div class="img-mask"></div>
      </a>
    </div>
    <house-mask class="lofty-house-mask-grid" v-if="house.isProtected"></house-mask>
    <div class="lofty-house-info-grid">
      <p class="lofty-house-price">{{ house.price }}</p>
      <p class="lofty-house-base">
        <span v-for="item in house.basic" :key="item.key">{{item.text}}</span>
      </p>
      <p class="lofty-feature-address">
        <a target="_blank" rel="noopener" :href="house.detailUrl">{{house.address}}</a>
      </p>
      <p v-if="house.showMls" class="lofty-house-id">
        MLS# {{ house.mlsListingId }}
      </p>
    </div>
    <div class="lofty-mls-info-grid">
      <p class="lofty-mls-text" v-html="house.provided"></p>
      <div v-if="house.mlsLogo" class="lofty-mls-logo">
        <img :src="house.mlsLogo" :alt="house.mlsOrg.name">
      </div>
    </div>
    <i @click="toggleCollect" style="font-size: 24px;" :class="['lofty_iconfont', house.collectStatus ? 'lofty-icon-heart-fill' : 'lofty-icon-heart']"></i>
  </div>
</template>

<script setup>
import collectHouse from "@/common/collect-house.js";
import { resizeImg, imgSrcset, FEATURE_IMG_SIZES } from "@/common/format/img-format.js";
import HouseMask from "@/components/house-card/houseMask.vue";
const { house } = defineProps({ house: Object });

function toggleCollect() {
  collectHouse(house.id, house.collectStatus, ()=>{
    house.collectStatus = !house.collectStatus
  })
}
</script>
<style lang="scss">
@use "./icon-heart" as *;
.lofty-house-card-grid {
  position: relative;
  cursor: pointer;
  @include media-600 {
    width: 100vw;
  }
  .lofty-house-img-grid {
    overflow: hidden;
    &:hover {
      img {
        transform: scale(1.1);
      }
    }
    a {
      text-decoration: none;
    }
    img {
      width: 100% !important;
      height: 560px;
      object-fit: cover;
      transition: transform 0.3s ease-in-out;
      @include media-600 {
        height: 400px;
      }
    }
    .img-mask {
      width: 100%;
      height: 100%;
      position: absolute;
      right: 0;
      bottom: 0;
      top: 0;
      left: 0;
      z-index: 2;
      overflow: hidden;
      background: linear-gradient(180deg, rgba(25, 25, 25, 0) 0%, rgba(25, 25, 25, 0.6) 66.96%);
    }
  }
  .lofty-house-info-grid {
    position: absolute;
    z-index: 10;
    left: 30px;
    bottom: 50px;
    color: #fff;
    @include media-600 {
      left: 15px;
    }
    .lofty-house-price {
      font-size: 26px;
      font-family: var(--lofty-font-regular-serif);
      color: inherit;
    }
    .lofty-house-base {
      margin: 14px 0 10px 0;
      font-size: 14px;
      font-family: var(--lofty-font-light);
      color: inherit;
      @include media-600 {
        margin: 10px 0 10px 0;
      }
    }
    .lofty-feature-address, .lofty-house-id {
      font-size: 14px;
      font-family: var(--lofty-font-light);
      color: inherit;
      @include media-600 {
        width: 100%;
      }
    }
  }
  .lofty-mls-info-grid {
    position: absolute;
    bottom: 20px;
    display: flex;
    align-items: end;
    z-index: 10;
    width: -webkit-fill-available;
    margin: 0 30px;
    @include media-600 {
      margin: 0 15px;
    }
    .lofty-mls-text {
      font-size: 12px;
      font-family: var(--lofty-font-light);
      font-style: italic;
      color: rgba(255,255,255,0.6);
    }
    .lofty-mls-logo {
      margin-left: auto;
      img {
        height: 24px;
      }
    }
  }
}
.lofty-house-mask-grid {
  .lofty-house-login-box {
    @include media-600 {
      position: relative;
      bottom: 50px;
    }
  }
}
</style>