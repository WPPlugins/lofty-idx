<template>
  <div class="lofty-check-group">
    <div class="lofty-check-group-item">
      <Checkbox :model-value="selectAll" @change="changeAll"></Checkbox>
      <span>All</span>
    </div>
    <div class="lofty-check-group-item" v-for="item in groups" :key="item.value" @click="changeSingle(item.value)">
      <Checkbox :model-value="model.includes(item.value)"></Checkbox>
      <span>{{ item.label }}</span>
    </div>
  </div>
</template>

<script setup>
import Checkbox from './index.vue';
const { groups } = defineProps({
  groups: {type: Array, default: () => []},
})
const model = defineModel({ default: []})
const selectAll = computed(()=>{
  return model.value.length === groups.length
});
function changeAll() {
  model.value = selectAll.value ? [] : groups.map(item => item.value)
}
function changeSingle(val) {
  if(model.value.includes(val)) {
    model.value.splice(model.value.indexOf(val), 1);
  } else {
    model.value.push(val);
  }
}
</script>
<style scoped lang="scss">
.lofty-check-group {
  display: flex;
  .lofty-check-group-item {
    display: flex;
    cursor: pointer;
    :deep(.lofty-checkbox-inline) {
      display: flex;
      align-items: center;
      .lofty-check {
        width: 16px;
        height: 16px;
        border: 1px solid #dadada;
        border-radius: 4px;
        line-height: 13px;
        text-align: center;
        cursor: pointer;
        background: #fff;
        &[disabled=true] {
          opacity: 0.4;
          cursor: no-drop;
        }
        .lofty_iconfont {
          font-size: 10px;
          color: #fff;
        }
      }
      .checked {
        background: #3858E9;
      }
    }
    > span {
      margin-left: 10px;
    }
  }
  .lofty-check-group-item + .lofty-check-group-item {
    margin-left: 30px;
  }
}
</style>