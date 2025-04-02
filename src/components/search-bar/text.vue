<template>
  <im-input class="lofty-text" style="height: 40px" v-model:value="model"></im-input>
</template>

<script setup>
import ImInput from '@/components/input/index.vue'
const model = defineModel({default: ''})
const props = defineProps({
  config: Object,
})
model.value = props.modelValue || ''
</script>
<style lang="scss">
.input_container {
  border: 1px solid #ddd;
  border-radius: 0;
  &:hover,
  &:focus {
    border-color: #111;
  }
}
</style>