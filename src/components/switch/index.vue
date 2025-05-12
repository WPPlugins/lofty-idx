<template>
  <div :class="['lofty-switch', model ? 'on':'off']" @click="change">
    <div :class="['switch-ball', model ? 'on':'off']"></div>
  </div>
</template>

<script setup>
const { needConfirm } = defineProps({needConfirm: Boolean})
const emits = defineEmits(['change'])
const model = defineModel()
function change() {
  if(!needConfirm) {
    model.value = !model.value
  }
  emits('change', !model.value)
}
</script>
<style lang="scss">
.lofty-switch {
  display: inline-block;
  width: 40px;
  height: 20px;
  border-radius: 20px;
  cursor: pointer;
  position: relative;
  transition: background 0.3s;
  margin-left: 10px;
  &.on {
    background: rgba(17, 17, 17, 1);
  }
  &.off {
    background: rgba(218, 218, 218, 1);
  }
  .switch-ball {
    position: absolute;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #fff;
    transition: left 0.3s;
    top: 2px;
    &.on {
      left: 22px;
    }
    &.off {
      left: 2px;
    }
  }
}
</style>