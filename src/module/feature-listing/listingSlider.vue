<template>
    <div class="lofty-listing-slider" v-if="list.length > 0">
      <img class="img-background" :src="backgroundImage" alt="">
      <div class="mask"></div>
      <div v-if="list.length===1" class="lofty-single-house">
        <house-slider :house="list[0]"></house-slider>
      </div>
      <swiper-container
          v-else
          init="false"
          ref="swiperRef"
          :class="{'swiper-hide-prev': layout === 'next' && !isMobile }"
          class="swiper-container">
        <swiper-slide :class="{'swiper-slide-flow': isCoverflow && !isMobile, 'swiper-slide-mobile': isMobile }"
                      v-for="(house, index) in list" :key="index">
          <house-slider :house="house"></house-slider>
        </swiper-slide>
      </swiper-container>
      <template v-if="list.length > 1 && !isMobile">
        <div v-if="layout!=='next'" class="listing-slider-prev-button" :class="{'sold-button': isCoverflow}">
          <i class="lofty_iconfont lofty-icon-arrow_06_left"></i>
        </div>
        <div class="listing-slider-next-button" :class="{'sold-button': isCoverflow, 'hide-prev': layout === 'next'}">
          <i class="lofty_iconfont lofty-icon-arrow_06_right"></i>
        </div>
      </template>
    </div>
    <div v-else class="lofty-listing-slider-empty">
      <div class="lofty-no-listing">
        <i class="lofty_iconfont lofty-icon-house_02"></i>
        <div class="no-listing-text">No Listing Found</div>
      </div>
    </div>

    <div v-if="showMore && list.length > 0"  @click="moreClick" class="lofty-more">
      {{moreText}}
    </div>


</template>

<script setup>
import store from './store.js';
import { register } from "swiper/element/bundle";
import { isMobile } from "@/util/index.js";
import BgImage from '@/static/feature-listing-slider.jpg';
import HouseSlider from "./houseSlider.vue";
register();
const { id, config } = defineProps({ id: String, config: Object })
const { onload, list, module, showMore, moreText, moreClick } = store[id]
const backgroundImage = LoftyIdxUtils.static_url(BgImage)
const layout = config.layout // next, prevNext, full
const isCoverflow = ['prevNext', 'next'].includes(layout)
function getLoop() {
  const len = list.value.length
  if (isMobile) {
    return len > 1
  } else {
    if(layout === 'full') {
      return len > 1
    } else if(layout === 'next') {
      return len > 2
    } else if(layout === 'prevNext') {
      return len > 3
    }
  }
}

onMounted(()=>{
  onload.then(()=>{
    init()
  })
})

function init() {
  if(list.value.length < 2) {
    return
  }
  if(list.value.length === 2 && layout === 'next') {
    list.value.push(...list.value)
  }
  const swiperEl = module.$('.swiper-container')
  let params = {
    navigation: {
      prevEl: ".listing-slider-prev-button",
      nextEl: ".listing-slider-next-button",
    },
    loop: getLoop(),
    initialSlide: (layout === 'prevNext' && list.value.length > 2) ? 1 : 0,
    observer: true,
    spaceBetween: isMobile ? 10: 0,
    speed: config.speed || 1000,
    centeredSlides: !isMobile && layout !== 'next',
    centeredSlidesBounds: false,
    injectStyles: [
      `:host .swiper-button-disabled {
        pointer-events: auto;
      }`
    ],
  }
  if (config.autoPlay) {
    params.autoplay = {
      delay: config.duration * 1000,
      pauseOnMouseEnter: true
    }
  }
  if (isCoverflow || isMobile) {
    params.slidesPerView = 'auto'
    params.effect = 'coverflow'
    params.coverflowEffect = {
      rotate: 0,
      depth: 0,
      scale: isMobile ? 1 : ((50 - (100 / window.innerWidth) * 100) / 50),
      slideShadows: false
    }
  }
  Object.assign(swiperEl, params);
  swiperEl.initialize();
}
const swiperRef = useTemplateRef('swiperRef')

</script>
<style lang="scss">
.lofty-single-house {
  width: 100%;
  @include media-600 {
    height: 400px;
    padding: 0 15px;
  }
}

.lofty-listing-slider-empty{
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
.lofty-listing-slider {
  width: 100%;
  height: 535px;
  padding-top: 60px;
  position: relative;
  display: flex;
  justify-content: flex-end;
  @include media-600 {
    padding-top: 40px;
    height: 400px;
  }
  .mask, .img-background {
    position: absolute;
    width: 100%;
    height: 100%;
    background: linear-gradient(180deg, rgba(255, 255, 255, 0.85) 0%, #FFFFFF 100%);
    left: 0;
    bottom: 0;
  }
  .img-background {
    object-fit: cover;
    filter: grayscale(100%);
  }
}
.swiper-container {
  width: 100%;
  height: 475px;
  position: relative;
  @include media-600 {
    height: 400px;
    padding-left: 10px;
  }
  .swiper-slide-flow {
    width: 50%;
  }
  .swiper-slide-mobile {
    width: calc(100% - 30px) !important;
  }
}
.swiper-hide-prev {
  width: calc(100% - 40px);
  margin-right: 0;
  .swiper-slide-flow {
    width: 70%;
  }
}
.listing-slider-prev-button,
.listing-slider-next-button {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  z-index: 10;
  width: 50px;
  height: 50px;
  line-height: 50px;
  border-radius: 50%;
  border: solid 1px #fff;
  text-align: center;
  cursor: pointer;
  i {
    color: #fff;
    font-size: 20px;
  }
  &.swiper-button-disabled {
    opacity: 0.4;
    cursor: default;
  }
  &:hover {
    background: rgba(255, 255, 255, 0.2);
  }
}
.sold-button {
  border: none;
  color: #fff;
  background: #111111;
  box-shadow: 0 4px 10px 0 #0000001A;
  &:after {
    content: '';
    position: absolute;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.15);
    left: 0;
    top: 0;
    display: none;
    border-radius: 50%;
  }
  &:hover {
    background: #111111;
    &:after {
      display: block;
    }
  }
}
.listing-slider-prev-button {
  left: 30px;
}
.listing-slider-prev-button.sold-button {
  left: calc(25% - 75px);
}
.listing-slider-next-button {
  right: 30px;
}
.listing-slider-next-button.sold-button {
  right: calc(25% - 75px);
}
.listing-slider-next-button.sold-button.hide-prev {
  right: 25%;
}
.lofty-more {
  margin: 40px auto;
  min-width: 200px;
  width: fit-content;
  padding: 0 20px;
  height: 50px;
  cursor: pointer;
  border: solid 1px #111;
  line-height: 50px;
  font-family: var(--lofty-font-regular);
  text-align: center;
  @include media-600 {
    max-width: calc(100% - 30px);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    margin-top: 50px;
    margin-left: auto;
    margin-right: auto;
  }
  &:hover {
    background-color: rgba(0, 0, 0, 0.1);
  }
}
</style>
<style lang="scss">
.swiper-slide-prev, .swiper-slide-next {
  .lofty-feature-listing-house {
    .lofty-house-price, .lofty-mls-info, .lofty-house-info, .lofty-feature-address, .collect {
      display: none;
    }
  }
}
</style>