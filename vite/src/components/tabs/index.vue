<template>
  <div class="lofty-tabs">
    <div v-for="tab in tabs" :class="{active: model === tab.value}"  class="lofty-tab-pane"
         :key="tab.value" @click="model = tab.value">{{tab.label}}</div>
    <slot></slot>
  </div>
</template>

<script setup>
const { tabs } = defineProps({
  tabs: {
    type: Array,
    default: ()=>[]
  }
})
const model = defineModel()
</script>
<style scoped lang="scss">
.lofty-tabs {
  display: flex;
  width: 100%;
  border-bottom: solid 1px rgba(218, 218, 218, 0.5);
  .lofty-tab-pane {
    height: 40px;
    cursor: pointer;
    margin-right: 30px;
    font-family: 'font-regular';
    white-space: nowrap;
    color: rgb(80, 80, 80);
    @include media-600 {
      margin-right: 20px;
    }
  }
  .active {
    color: rgb(25, 25, 25);
    font-family: 'font-bold';
    border-bottom: solid 4px rgb(25, 25, 25);
  }
}
</style>