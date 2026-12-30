<template>
  <div class="lofty-house-card-gallery">
    <div class="lofty-house-img-gallery">
      <a target="_blank" rel="noopener" :href="house.detailUrl">
        <img loading="lazy" :sizes="FEATURE_IMG_SIZES" :srcset="imgSrcset(house.previewPicture)" :src="resizeImg(house.previewPicture)" :alt="house.address" />
        <div class="img-mask"></div>
      </a>
      <house-mask v-if="house.isProtected" :show-lock="!isMobile"></house-mask>
    </div>
    <div class="lofty-house-info-gallery">
      <p class="lofty-house-price">{{ house.price }}</p>
      <p class="lofty-house-base">
        <span v-for="item in house.basic" :key="item.key">{{ item.text }}</span>
      </p>
      <p class="lofty-feature-address">
        <a target="_blank" rel="noopener" :href="house.detailUrl">{{ house.address }}</a>
      </p>
      <p v-if="house.showMls" class="lofty-house-id">
        MLS# {{ house.mlsListingId }}
      </p>
      <div class="lofty-mls-info-gallery">
        <p class="lofty-mls-text" v-html="house.provided"></p>
        <div v-if="house.mlsLogo" class="lofty-mls-logo">
          <img :src="house.mlsLogo" :alt="house.mlsOrg.name" />
        </div>
      </div>
    </div>
    <i @click="toggleCollect" style="font-size: 24px;" :class="['lofty_iconfont', house.collectStatus ? 'lofty-icon-heart-fill' : 'lofty-icon-heart']"></i>
  </div>
</template>

<script setup>
import collectHouse from "@/common/collect-house.js";
import { resizeImg, imgSrcset, FEATURE_IMG_SIZES } from "@/common/format/img-format.js";
import HouseMask from "@/components/house-card/houseMask.vue";
import { isMobile } from "@/util/index.js";
const { house } = defineProps({ house: Object });

function toggleCollect() {
  collectHouse(house.id, house.collectStatus, ()=>{
    house.collectStatus = !house.collectStatus
  })
}
</script>
<style lang="scss">
@use "./icon-heart" as *;
.lofty-house-card-gallery {
  position: relative;
  height: 400px;
  cursor: pointer;
  overflow: hidden;
  .lofty-house-img-gallery {
    height: 100%;
    width: 100%;
    position: absolute;
    left: 0;
    top: 0;
    z-index: 1;
    a {
      text-decoration: none;
    }
    img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      filter: grayscale(100%);
      transition: transform 500ms ease;
      @include media-600 {
        filter: grayscale(0);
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
      display: none;
      background: linear-gradient(
        180deg,
        rgba(0, 0, 0, 0) 0%,
        rgba(0, 0, 0, 0.4) 66.96%
      );
      @include media-600 {
        display: block;
      }
    }
  }
  .lofty-house-info-gallery {
    width: 100%;
    position: absolute;
    z-index: 10;
    left: 0;
    bottom: 0;
    color: #fff;
    transform: translateY(0);
    transition: all 500ms ease;
    @include media-600 {
      bottom: 15px;
    }
    .lofty-house-price {
      color: inherit;
      width: fit-content;
      font-size: 26px;
      line-height: 1.2;
      padding: 10px 20px;
      font-family: var(--lofty-font-bold);
      background: linear-gradient(90deg, #5f3808 0%, rgba(95, 56, 8, 0) 100%);
      @include media-600 {
        padding: 10px 20px 10px 15px;
      }
    }
    .lofty-house-base {
      color: inherit;
      margin: 10px 20px 0 20px;
      font-size: 14px;
      @include media-600 {
        margin: 10px 15px 0 15px;
      }
    }
    .lofty-feature-address, .lofty-house-id {
      color: inherit;
      margin: 5px 10px 10px 20px;
      font-size: 14px;
      @include media-600 {
        margin: 5px 15px 0 15px;
      }
    }
    .lofty-mls-info-gallery {
      margin: 0 20px;
      font-size: 12px;
      justify-content: space-between;
      align-items: flex-end;
      gap: 20px;
      color: rgba(255, 255, 255, 0.8);
      display: none;
      @include media-600 {
        margin: 0 15px;
        display: flex;
        color: rgba(255, 255, 255, 1);
      }
      .lofty-mls-text {
        color: inherit;
      }
      .lofty-mls-logo {
        height: 24px;
        img {
          max-height: 100%;
        }
      }
    }
  }
  &:hover {
    .img-mask {
      display: block;
    }
    @include media-min-600 {
      .lofty-house-img-gallery {
        img {
          transform: scale(1.2);
          filter: grayscale(0);
        }
      }
      .lofty-house-info-gallery {
        transform: translateY(-20px);
        .lofty-mls-info-gallery {
          display: flex;
        }
      }
    }
  }
}
</style>
