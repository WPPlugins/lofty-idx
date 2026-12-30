<template>
  <div class="lofty-feature-listing-house">
    <div class="lofty-house-img">
      <a target="_blank" rel="noopener" :href="house.detailUrl">
        <img loading="lazy" :sizes="FEATURE_IMG_SIZES" :srcset="imgSrcset(house.previewPicture)" :src="resizeImg(house.previewPicture)" :alt="house.address">
        <div class="img-mask"></div>
      </a>
    </div>
    <house-mask class="lofty-house-mask-slider" v-if="house.isProtected"></house-mask>
    <div class="lofty-house-price">
      {{ house.price }}
    </div>
    <i @click="toggleCollect" :class="['lofty_iconfont', 'collect', house.collectStatus ? 'lofty-icon-heart-fill' : 'lofty-icon-heart']"></i>
    <div class="lofty-house-info">
      <p class="lofty-feature-address">
        <a target="_blank" rel="noopener" :href="house.detailUrl">{{house.address}}</a>
      </p>
      <p class="lofty-house-base">
        <span v-for="item in house.basic" :key="item.key">{{item.text}}</span>
      </p>
      <p v-if="house.showMls" class="lofty-house-id">
        MLS# {{ house.mlsListingId }}
      </p>
    </div>
    <div class="lofty-mls-info">
      <p class="lofty-mls-text" v-html="house.provided"></p>
      <div v-if="house.mlsLogo" class="lofty-mls-logo">
        <img :src="house.mlsLogo" :alt="house.mlsOrg.name">
      </div>
    </div>
    <slot></slot>
  </div>
</template>

<script setup>
import collectHouse from "@/common/collect-house.js";
import { resizeImg, imgSrcset, FEATURE_IMG_SIZES } from "@/common/format/img-format.js";
import HouseMask from "@/components/house-card/houseMask.vue";
const { house } = defineProps({house: Object})

function toggleCollect() {
  collectHouse(house.id, house.collectStatus, ()=>{
    house.collectStatus = !house.collectStatus
  })
}
</script>
<style lang="scss">
@use "./icon-heart" as *;
.lofty-feature-listing-house {
  height: 100%;
  width: 100%;
  position: relative;
  flex: none;
  overflow: hidden;
  .lofty-house-img {
    height: 100%;
    width: 100%;
    position: absolute;
    left: 0;
    top: 0;
    z-index: 1;
    transition: transform 0.3s ease-in-out;
    @include media-600 {
      height: 225px;
    }
    a {
      display: block;
      height: 100%;
      width: 100%;
      text-decoration: none;
      img {
        height: 100%;
        width: 100%;
        object-fit: cover;
        @include media-600 {
          height: 225px;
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
        background-color: rgba(25, 25, 25, 0.5);
      }
    }
    &:hover {
      transform: scale(1.1);
    }
  }
  .lofty-house-mask-slider {
    @include media-600 {
      height: 225px;
    }
  }
  .lofty-icon-heart-fill, .lofty-icon-heart{
    right: 30px;
    top: 110px;
    font-size: 24px;
    @include media-600 {
      right: 20px;
      top: 180px;
      display: block!important;
    }
  }
  .lofty-house-price {
    position: absolute;
    top: 25px;
    right: 30px;
    font-family: var(--lofty-font-regular-serif);
    font-size: 24px;
    color: #fff;
    z-index: 10;
    @include media-600 {
      color: #191919;
      top: 235px;
      left: 0;
    }
  }
  .lofty-house-info {
    color: #fff;
    z-index: 10;
    position: relative;
    padding-top: 30px;
    padding-left: 30px;
    @include media-600 {
      margin: 0;
      padding-top: 0;
      padding-left: 0;
      left: 30px;
      top: 260px;
      color: #191919;
    }
    .lofty-feature-address {
      font-size: 24px;
      width: 75%;
      word-break: break-word;
      color: inherit;
      a {
        font-family: var(--lofty-font-play-medium);
        text-decoration: none;
      }
      @include media-600 {
        font-size: 14px;
        position: relative;
        right: 30px;
        top: 40px;
        width: 95%;
        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;
        a {
          font-family: var(--lofty-font-regular);
        }
      }
    }
    .lofty-house-base {
      margin-top: 10px;
      font-family: var(--lofty-font-regular);
      font-size: 14px;
      color: inherit;
      span+span {
        &:before {
          content: "|";
          color: #fff;
          margin: 0 6px;
          position: relative;
          bottom: 1px;
        }
      }
      @include media-600 {
        position: relative;
        right: 30px;
        margin-top: 0;
        span+span {
          &:before {
            color: #191919;
          }
        }
      }
    }
    .lofty-house-id {
      margin-top: 10px;
      font-family: var(--lofty-font-regular);
      font-size: 14px;
      color: inherit;
      @include media-600 {
        position: relative;
        right: 30px;
        top: 6px;
        font-size: 12px;
      }
    }
  }
  .lofty-mls-info {
    position: absolute;
    bottom: 20px;
    display: flex;
    align-items: end;
    z-index: 10;
    width: -webkit-fill-available;
    margin: 0 30px;
    color: #fff;
    @include media-600 {
      margin: 0;
      color: #191919;
      left: 0;
      bottom: 40px;
    }
    .lofty-mls-text {
      font-size: 12px;
      font-family: var(--lofty-font-light);
      font-style: italic;
      color: rgba(255,255,255,0.8);
      @include media-600 {
        color: rgba(25,25,25);
        margin-right: 10px;
      }
    }
    .lofty-mls-logo {
      margin-left: auto;
      display: flex;
      img {
        height: 24px;
        margin-top: auto;
      }
    }
  }
}
</style>