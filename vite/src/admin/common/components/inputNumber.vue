<template>
  <div class="lofty-input-number">
    <input type="text" :value="model" @input="onInput" @blur="onBlur" />
    <span class="number-up" @click="onIncrease" :disabled="disabledIncrease"
      ><i class="lofty_iconfont lofty-icon-arrow_01_up"></i
    ></span>
    <span class="number-down" @click="onDecrease" :disabled="disabledDecrease"
      ><i class="lofty_iconfont lofty-icon-arrow_01_down"></i
    ></span>
  </div>
</template>

<script setup>
import { computed } from "vue";
const { min, max, step } = defineProps({
  min: {
    type: Number,
  },
  max: {
    type: Number,
  },
  step: {
    type: Number,
    default: 1,
  },
});

const model = defineModel();
const updateValue = (value) => {
  model.value = value;
  if (value === "") {
    model.value = value;
    return;
  }
  model.value = +value;
};

function onInput(e) {
  const value = e.target?.value;
  if (value === "") {
    updateValue(value);
    return;
  }
  const validValue = e.target?.value?.replace(/[^0-9]/g, "");
  e.target.value = validValue;
  updateValue(validValue);
}
function onBlur(e) {
  const value = e.target?.value;
  let newValue = value;
  if (value === "") {
    e.target.value = min;
    newValue = min;
    updateValue(newValue);
    return;
  }
  if (+value > max) {
    e.target.value = max;
    newValue = max;
  }
  if (+value < min) {
    e.target.value = min;
    newValue = min;
  }
  updateValue(newValue);
}

const disabledIncrease = computed(() => {
  return model.value >= max;
});

const disabledDecrease = computed(() => {
  return model.value <= min;
});

function onIncrease() {
  if (disabledIncrease.value) {
    return;
  }
  let count = +model.value;
  count += step;
  if (count > max) {
    count = max;
  }
  updateValue(count);
}

function onDecrease() {
  if (disabledDecrease.value) {
    return;
  }
  let count = +model.value;
  count -= step;
  if (count < min) {
    count = min;
  }
  updateValue(count);
}
</script>

<style lang="scss" scoped>
.lofty-input-number {
  position: relative;
  .number-up,
  .number-down {
    width: 36px;
    height: 50%;
    text-align: center;
    position: absolute;
    right: 0;
    color: $gray-800;
    border-left: 1px solid $gray-600;
    cursor: pointer;
    i {
      font-size: 9px;
    }
    &[disabled="true"] {
      i {
        cursor: no-drop;
        opacity: 0.4;
      }
    }
    &:not([disabled="true"]):hover {
      i {
        color: $color-theme;
      }
    }
  }
  .number-up {
    top: 0;
    border-bottom: 1px solid $gray-600;
  }
  .number-down {
    bottom: 0;
  }
}
</style>
