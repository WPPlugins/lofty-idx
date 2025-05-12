<template>
  <Dropdown v-if="outSide" class="lofty-single-select-box" :left="0">
    <span class="lofty-show-name">{{ showName }}</span>
    <template #menu>
      <ul class="lofty-result-list">
        <li class="lofty-result-item" @click="change('')">
          <span>Any</span><i v-show="!model" class="lofty_iconfont lofty-icon-checked"></i>
        </li>
        <li class="lofty-result-item" @click="change(true)">
          <span>Only {{config.label}}</span><i v-show="model" class="lofty_iconfont lofty-icon-checked"></i>
        </li>
      </ul>
    </template>
  </Dropdown>

  <div v-else class="lofty-checkbox-compo" @click="toggleValue">
    <div class="lofty-check" :class="{'checked': model}">
      <i v-show="model" class="lofty_iconfont lofty-icon-checked"></i></div>
  </div>
</template>

<script setup>
import Dropdown from "@/components/dropdown/index.vue";
const model = defineModel()
const emits = defineEmits(["change"]);
const props = defineProps({
  outSide: Boolean,
  config: Object
})
if(props.modelValue) {
  model.value = !!props.modelValue
}
const showName = computed(()=>{
  if(model.value) {
    return `Only ${props.config.label}`
  }
  return props.config.label
})
function toggleValue() {
  model.value = !model.value
  emits('change', model.value)
}
function change(val) {
  model.value = val
  emits('change', model.value)
}
</script>

<style lang="scss">
.lofty-checkbox-compo {
  display: flex;
  align-items: center;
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
  .checked {
    background: #fff;
  }
}
.lofty-single-select-box {
  border: 1px solid #dddddd;
  padding: 8px 15px;
  margin-right: 10px;
  .lofty-show-name {
    cursor: pointer;
    font-size: 14px;
    font-weight: 400;
    margin-right: 10px;
  }
  .lofty-result-list {
    overflow: auto;
    max-height: 240px;
    min-width: 200px;
    max-width: 300%;
    margin: 0;
    .lofty-result-item {
      font-size: 14px;
      font-weight: 400;
      line-height: 44px;
      text-align: left;
      padding: 0 10px;
      display: flex;
      justify-content: space-between;
      cursor: pointer;
      &:hover {
        background: rgba(17, 17, 17, 0.051);
      }
    }
  }
}
</style>