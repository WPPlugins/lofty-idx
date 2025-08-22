<template>
  <div class="lofty-feature-listing-gallery" v-if="list.length > 0">
    <img class="img-background" :src="backgroundImage" alt="" />
    <div class="mask"></div>
    <div class="gallery-house-content">
      <div class="title-info">
        <div class="title">{{config.title}}</div>
        <div class="line"></div>
        <div
          v-if="showMore && !isMobile"
          class="lofty-more-btn"
          @click="moreClick"
        >
          {{ moreText }}
        </div>
      </div>
      <house-grid
        v-for="house in list"
        class="gallery-house-card"
        :key="house.id"
        :house="house"
      ></house-grid>
    </div>
    <div v-if="showMore && isMobile" class="lofty-more-btn" @click="moreClick">
      {{ moreText }}
    </div>
  </div>
  <div v-else class="lofty-feature-listing-gallery-empty">
    <div class="lofty-no-listing">
      <i class="lofty_iconfont lofty-icon-house_02"></i>
      <div class="no-listing-text">No Listing Found</div>
    </div>
  </div>
</template>

<script setup>
import { isMobile } from "@/util/index.js";
import store from "./store.js";
import BgImage from "@/static/feature-listing-gallery.jpg";
import HouseGrid from "./houseGallery.vue";
const { id, config } = defineProps({ id: String, config: Object });
const { list, showMore, moreText, moreClick } = store[id];
const backgroundImage = LoftyIdxUtils.static_url(BgImage);
</script>
<style lang="scss">
.lofty-feature-listing-gallery-empty{
  width: 100%;
  height: 535px;
  display: flex;
  justify-content: center;
  align-items: center;
  @include media-600 {
    padding-top: 40px;
    height: 400px;
  }
}
.lofty-feature-listing-gallery {
  position: relative;
  padding-top: 80px;
  background-size: cover;
  background-position: center;
  @include media-600 {
    padding-top: 0;
  }
  .mask,
  .img-background {
    position: absolute;
    width: 100%;
    height: 100%;
    background: linear-gradient(
      180deg,
      rgba(255, 255, 255, 0.85) 0%,
      #ffffff 100%
    );
    left: 0;
    bottom: 0;
  }
  .img-background {
    object-fit: cover;
    filter: grayscale(100%);
  }
  .gallery-house-content {
    display: flex;
    flex-wrap: wrap;
    gap: 2px;
    position: relative;
    z-index: 3;
    @include media-600 {
      flex-direction: column;
    }
  }
  .title-info {
    width: 30%;
    padding-right: 70px;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: end;
    gap: 20px;
    font-family: var(--lofty-font-play-bold);
    @include media-600 {
      align-items: flex-start;
      width: 100%;
      padding: 20px 15px;
      gap: 15px;
    }
    .title {
      font-size: 48px;
      font-weight: 700;
      line-height: 1.5;
      text-align: right;
      text-transform: uppercase;
      @include media-600 {
        text-align: left;
        display: flex;
        flex-direction: column;
        gap: 5px;
        font-size: 34px;
        font-family: var(--lofty-font-play-bold);
      }
    }
    .line {
      width: 100px;
      height: 1px;
      background: #000000;
      margin-bottom: 20px;
    }
  }
  .lofty-more-btn {
    position: relative;
    z-index: 3;
    min-width: 200px;
    max-width: calc(100% - 50px);
    padding: 15px;
    text-align: center;
    color: #111111;
    border: 1px solid #a8a8a8;
    border-radius: 1px;
    cursor: pointer;
    @include media-600 {
      margin: 18px 15px 40px;
      max-width: 100%;
    }
    &:hover {
      background: rgba(0, 0, 0, 0.1);
    }
  }
  .gallery-house-card {
    width: calc(35% - 2px);
    flex-grow: 1;
    height: 400px;
    &:nth-child(6n + 1),
    &:nth-child(6n + 6) {
      width: 30%;
    }
    @include media-600 {
      width: 100% !important;
      height: 264px;
    }
  }
}
</style>
