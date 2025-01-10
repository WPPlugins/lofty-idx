<template>
  <div :class="['tooltip-wrapper', wrapCls]" @mouseenter="showTooltip = true" @mouseleave="showTooltip = false">
    <div class="trigger">
      <slot name="trigger"></slot>
    </div>
    <div class="tooltip" v-if="showTooltip">
      <slot name="content"></slot>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';

const props=defineProps({
  wrapCls: String,
})

const showTooltip = ref(false);
</script>

<style scoped lang="scss">
@use "@/styles/common/variables" as *;
@use "@/styles/common/mixins" as *;
.tooltip-wrapper {
  position: relative;
  display: inline-block;
}

.trigger {
  cursor: pointer;
}

.tooltip {
  margin-top: 5px;
  position: absolute;
  top: 100%;
  left: 0;
  background-color: $gray-900;
  color: #fff;
  padding: 8px;
  border-radius: 4px;
  @include body-md;
  width: max-content;
  max-width: 240px;
  z-index: 1;
  word-break: break-word;
}
</style>