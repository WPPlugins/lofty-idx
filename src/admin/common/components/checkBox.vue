<template>
  <div class="lofty-checkbox-compo" @click="toggleValue">
    <div class="lofty-check" :class="{'checked': condition}" :disabled="disabled">
      <i v-show="condition" class="lofty_iconfont lofty-icon-checked"></i>
    </div>
    <slot></slot>
  </div>
</template>

<script setup>
import {ref, watch} from "vue";

const { config, initialCondition, asNormal, modelValue, disabled } = defineProps({
  config: {
    type: Object,
    default: ()=> ({})
  },
  initialCondition: {
    type: Boolean,
    default: false
  },
  // when act as a normal checkbox, you can only use model-value prop
  modelValue: {
    type: Boolean,
    default: false
  },
  asNormal: {
    type: Boolean,
    default: false
  },
  disabled: {
    type: Boolean,
    default: false
  }
})
const emit=defineEmits(['update:condition', 'update:modelValue']);
const condition=ref(initialCondition || modelValue)
const updateCondition = newVal => {
  emit('update:condition', newVal)
}

function toggleValue() {
  if(disabled){
    return
  }
  condition.value = !condition.value
  emit('update:modelValue', condition.value)
  if(!asNormal){
    updateCondition(condition.value)
  }
}

watch(()=> modelValue, (newVal)=> {
  condition.value=newVal
})
</script>

<style scoped lang="scss">
@use "@/styles/common/variables" as *;
.lofty-checkbox-compo {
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
    background: $color-theme;
  }
}
</style>