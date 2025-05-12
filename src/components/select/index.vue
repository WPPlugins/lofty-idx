<template>
  <div class="lofty-select-wrapper" :style="style"
       @click="showList = !showList" v-out-click="()=>{showList = false}">
    <slot name="label" :label="label">
      <span class="label-txt">{{ label }}</span>
    </slot>
    <span class="lofty_iconfont lofty-icon-arrow-down" :class="{ up: showList }"></span>
    <div
        v-show="showList"
        class="data-list"
        @wheel.stop="() => {}"
        @drag.stop="() => {}"
        @touchmove.stop="() => {}"
        @touchstart.stop="() => {}"
        @touchend.stop="() => {}"
    >
      <ul>
        <li v-if="showAll" @click="changeAll">ALL</li>
        <li
            v-for="(item, index) in list"
            :key="index"
            @click="changeSelect(item)"
        >
          {{ item.label }}
          <i v-show="model===item.value" class="lofty_iconfont lofty-icon-checked"></i>
        </li>
      </ul>
    </div>
  </div>
</template>
<script setup>
import directive from "@/common/directive/outsideclick.js";
const { list, size } = defineProps({
  showAll: Boolean,
  list: Array,
  size: {
    type: String,
    default: 'medium'
  }
})
const model = defineModel()
const showList = ref(false)
const emits = defineEmits(["change"]);
const label = computed(()=> (list.find(t => t.value === model.value))?.label || '')
const style = computed(()=>{
  return {
    height: `${size === 'small' ? 36: 40}px`,
  }
})
const vOutClick = directive

function changeSelect(item) {
  if (item.value === model.value) {
    return
  }
  emits('change', item.value, item);
  model.value = item.value;
}

function changeAll() {
  emits('change', '');
  model.value = '';
}
</script>
<style lang="scss">
.lofty-select-wrapper {
  background: #ffffff;
  border: 1px solid #DADADA;
  padding: 0 10px;
  display: flex;
  align-items: center;
  position: relative;
  cursor: pointer;
  .label-txt {
    font-size: 14px;
    color: rgb(25,25,25);
  }
  .lofty_iconfont {
    font-size: 14px;
    margin-left: auto;
    &.up {
      transform: rotate(180deg);
    }
  }
  .data-list {
    background: #ffffff;
    padding: 8px 0;
    margin-top: 8px;
    position: absolute;
    width: 100%;
    left: 0;
    top: 100%;
    z-index: var(--level-high, 500);
    overflow-y: auto;
    box-shadow: 0 4px 30px 0 rgba(0, 0, 0, 0.1);
    ul {
      margin: 0;
      li {
        font-size: 14px;
        line-height: 44px;
        color: rgb(17,17,17);
        padding-left: 15px;
        cursor: pointer;
        white-space: nowrap;
        text-overflow: ellipsis;
        overflow: hidden;
        display: flex;
        justify-content: space-between;
        padding-right: 10px;
        font-family: 'font-regular';
        &:hover {
          background: #f6f7fb;
        }
      }
    }
  }

  &:hover {
    border-color: #111;
  }
}
</style>
