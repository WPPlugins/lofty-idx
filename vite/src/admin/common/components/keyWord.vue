<template>
  <div class="lofty-keyword">
    <div class="lofty-keyWord-tags">
      <label class="lofty-keyWord-tag" v-for="(tag, index) in condition" :key="index">
        <span class="lofty-tag-text">{{ tag}}</span>
        <i class="lofty_iconfont lofty-icon-close" @click.stop="removeTag(index)"></i>
      </label>
      <input v-model="keyword" type="text" class="lofty-keyword-input" @blur="addTag" @keyup.enter.native="addTag">
    </div>
  </div>
</template>

<script setup>
import {ref} from "vue";

const { config, initialCondition } = defineProps({
  config: {
    type: Object,
    default: ()=> ({})
  },
  initialCondition: {
    type: Array,
    default: []
  },
})
const emit=defineEmits(['update:condition']);
const condition=ref(initialCondition || [])
const updateCondition = newVal => {
  emit('update:condition', newVal)
}

const keyword = ref('')

function addTag() {
  if(keyword.value && condition.value.indexOf(keyword.value) === -1) {
    condition.value.push(keyword.value)
    keyword.value = ''
    updateCondition(condition.value)
  }
}

function removeTag(index) {
  condition.value.splice(index, 1)
  updateCondition(condition.value)
}
</script>

<style scoped lang="scss">
@use "@/styles/media" as *;
.lofty-keyword {
  display: flex;
  width: 100%;
  border: 1px solid $gray-600;
  border-radius: $radius-small;
  padding: 4px 12px;
  &:hover,
  &:focus {
    border-color: $color-theme;
  }
  @include media-600 {
    flex-wrap: wrap;
  }
  .lofty-keyWord-tags {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    flex: 1;
    .lofty-keyWord-tag {
      display: inline-flex;
      justify-content: space-between;
      align-items: center;
      column-gap: 5px;
      background-color: $color-theme-alpha-04;
      color: $color-theme;
      padding: 2px 8px;
      .lofty-tag-text {
        line-height: 20px;
      }
      .lofty-icon-close {
        font-size: 10px;
        cursor: pointer;
      }
    }
    .lofty-keyword-input {
      border: 0;
      box-shadow: none;
      padding: 0;
      flex: 1;
      width: 100%;
      height: 30px;
    }
  }
}
</style>