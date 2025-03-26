<template>
  <div class="lofty-checkbox-inline" @click="toggleValue">
    <div class="lofty-check" :class="{checked: model}">
      <i :style="{visibility: model ? 'visible': 'hidden'}" class="lofty_iconfont lofty-icon-checked"></i></div>
  </div>
</template>

<script setup>
const model = defineModel();
const emits = defineEmits(["change"]);
function toggleValue() {
  model.value = !model.value
  emits('change', model.value)
}
</script>

<style lang="scss" scoped>
.lofty-checkbox-inline {
  display: inline-block;
  .lofty-check {
    width: 16px;
    height: 16px;
    border: 1px solid #505050;
    line-height: 11px;
    text-align: center;
    cursor: pointer;
    .lofty_iconfont {
      font-size: 12px;
      color: #111;
    }
  }
}
</style>
