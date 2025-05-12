<template>
  <div class="lofty-tooltip-wrapper"
       v-out-click="hide"
       @click="show"
       @mouseenter="mouseenter"
       @mouseleave="mouseleave">
    <div class="trigger" ref="trigger">
      <slot name="trigger"></slot>
    </div>
    <div class="lofty-tooltip" ref="tooltip" v-show="showTooltip">
      <slot name="content"></slot>
    </div>
  </div>
</template>

<script setup>
import directive from "@/common/directive/outsideclick.js";
import { isMobile } from "@/util/index.js";
const vOutClick = directive;

const { right } = defineProps({
  right: {
    type: Boolean,
  }
})
const showTooltip = ref(false);
const tooltip = useTemplateRef('tooltip');
const trigger = useTemplateRef('trigger');

function show() {
  if(isMobile) {
    showTooltip.value = true
  }
}
function hide() {
  if(isMobile) {
    showTooltip.value = false
  }
}
function mouseenter() {
  if(!isMobile) {
    showTooltip.value = true
  }
}
function mouseleave() {
  if(!isMobile) {
    showTooltip.value = false
  }
}
watch(showTooltip, (newVal) => {
  if(newVal) {
    nextTick(() => {   // 如果太下面了就，就往上tip
      const rect = trigger.value.getBoundingClientRect();
      if((rect.top + 100) > window.innerHeight) {  // 离浏览器下边缘太近了，需要往上弹窗
        tooltip.value.style.bottom = '20px'
        tooltip.value.style.top = ''
      }
      if(right) {
        tooltip.value.style.right = '0px'
        tooltip.value.style.left = 'unset'
      }
    })
  } else {
    tooltip.value.style.top = '100%'
    tooltip.value.style.bottom = ''
  }
})
</script>

<style scoped lang="scss">
@use "@/styles/common/variables" as *;
@use "@/styles/common/mixins" as *;
.lofty-tooltip-wrapper {
  position: relative;
  display: inline-block;
}

.trigger {
  cursor: pointer;
}

.lofty-tooltip {
  margin-top: 5px;
  position: absolute;
  left: 0;
  background-color: $gray-900;
  font-weight: 400;
  color: #fff;
  padding: 8px;
  border-radius: 4px;
  @include body-md;
  width: max-content;
  max-width: 240px;
  z-index: 999;
  word-break: break-word;
}
</style>