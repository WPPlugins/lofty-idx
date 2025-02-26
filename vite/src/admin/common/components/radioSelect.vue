<template>
  <Dropdown
    class="lofty-single-select-box"
    :left="-1"
    :top="40"
    border-hover-color="#3858E9"
    border-radius="2px"
    :menu-style="{ width: '100%', padding: '0' }"
  >
    <span class="lofty-show-name">{{ showName }}</span>
    <template #menu>
      <ul class="lofty-result-list">
          <li class="lofty-result-item" @click="changeAll">
            <span>Any</span>
            <i v-show="condition === ''" class="lofty_iconfont lofty-icon-checked"></i>
          </li>
          <li class="lofty-result-item" @click="change(true)">
            <span>Yes</span>
            <i v-show="condition" class="lofty_iconfont lofty-icon-checked"></i>
          </li>
          <li class="lofty-result-item" @click="change(false)">
            <span>No</span>
            <i v-show="condition===false" class="lofty_iconfont lofty-icon-checked"></i>
          </li>
      </ul>
    </template>
  </Dropdown>
</template>

<script setup>
import Dropdown from "@/components/dropdown/index.vue";
import { ref, watch } from "vue";

const { initialCondition } = defineProps({
  initialCondition: {
    type: [String, Boolean],
    default: ""
  }
});
const emit = defineEmits(["update:condition"]);
const condition = ref(initialCondition || '');
const updateCondition = (newVal) => {
  emit("update:condition", newVal);
};

watch(
  () => initialCondition,
  (newValue) => {
    condition.value = newValue;
  }
);

const showName = computed(() => {
  if(condition.value === true) {
    return 'Yes'
  } else if(condition.value === false) {
    return 'No'
  }
  return "Any";
});

function change(val) {
  condition.value = val;
  updateCondition(condition.value);
}
function changeAll() {
  condition.value = '';
  updateCondition(condition.value);
}
</script>

<style scoped lang="scss">
@use "@/styles/common/variables" as *;

.lofty-single-select-box {
  border: 1px solid $gray-600;
  padding: 10px 12px;
  border-radius: $radius-small;
  //margin-right: 10px;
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
    .lofty-result-item {
      font-size: 14px;
      font-weight: 400;
      line-height: 40px;
      text-align: left;
      padding: 0 10px;
      display: flex;
      justify-content: space-between;
      cursor: pointer;
      &:hover {
        background: $gray-100;
      }
      > i {
        font-size: 14px;
      }
    }
  }
}
</style>
