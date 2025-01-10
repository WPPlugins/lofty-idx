<template>
  <im-input style="height: 40px" v-model:value="condition" @blur="updateCondition"></im-input>
</template>

<script setup>
import ImInput from '@/components/input/index.vue'
import {ref} from "vue";

const { config, initialCondition } = defineProps({
  config: {
    type: Object,
    default: ()=> ({})
  },
  initialCondition: {
    type: String,
    default: ''
  },
})
const emit=defineEmits(['update:condition']);
const condition=ref(initialCondition || '')
const updateCondition = newVal => {
  emit('update:condition', newVal)
}

// const model = defineModel({default: ''})
// const props = defineProps({
//   config: Object,
// })
// model.value = props.modelValue || ''
</script>