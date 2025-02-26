<template>
  <div class="lofty-admin-layout-config">
    <div
      class="config-layout"
      v-for="item in config"
      :key="item.value"
      :class="{ active: model === item.value }"
      @click="changeLayout(item.value)"
    >
      <img :src="item.img" alt="" />
      <span class="name">{{ item.label }}</span>
      <div class="selected-mark" v-if="model === item.value">
        <i class="lofty_iconfont lofty-icon-checked_bold"></i>
      </div>
    </div>
  </div>
</template>

<script setup>
import gridImg from "@/static/layout-grid.png";
import gridMapImg from "@/static/layout-grid-map.png";
const model = defineModel();
const { config } = defineProps({
  config: {
    type: Array,
    default() {
      return [
        { label: "Grid", value: "grid", img: LoftyIdxUtils.static_url(gridImg) },
        { label: "Map+Grid", value: "map-grid", img: LoftyIdxUtils.static_url(gridMapImg)}
      ];
    }
  }
})
function changeLayout(value) {
  model.value = value;
}
</script>

<style lang="scss" scoped>
.lofty-admin-layout-config {
  display: flex;
  gap: 30px;
  .config-layout {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    position: relative;
    img {
      border: 1px solid $gray-200;
      border-radius: 2px;
      height: 150px;
      box-sizing: border-box;
      cursor: pointer;
    }
    .name {
      font-size: 14px;
      color: $gray-700;
    }
    .selected-mark {
      position: absolute;
      width: 36px;
      height: 36px;
      right: 0;
      top: 0;
      text-align: center;
      border-radius: 2px;
      background-image: linear-gradient(
        to right top,
        transparent 50%,
        $color-theme 50%
      );
      i {
        position: absolute;
        bottom: 20px;
        right: 4px;
        font-size: 12px;
        line-height: 1;
        color: #fff;
      }
    }
    &.active,
    &:hover {
      img {
        border-width: 1px;
        border-color: $color-theme;
      }
    }
  }
}
</style>
