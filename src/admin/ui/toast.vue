<template>
  <div v-if="visible" :class="['lofty-toast-container', {'is-error': isError}]">
    <div class="message">{{ curMsg }}</div>
  </div>
</template>

<script setup>
import { ref } from 'vue';

const props=defineProps({
  message: {
    type: String,
    default: '',
  },
  duration: {
    type: Number,
    default: 3000
  }
});

const visible = ref(false);
const curMsg=ref(props.message);
const isError=ref(false)

function info(msg='', options={}){
  visible.value = true;
  curMsg.value = msg;
  if(options.err){
    isError.value = true;
  }
  setTimeout(()=> {
    visible.value = false;
  }, options.duration || props.duration);
}

defineExpose({
  info,
})
</script>

<style lang="scss" scoped>
@use "@/styles/common/variables" as *;
@use "@/styles/common/mixins" as *;
.lofty-toast-container {
  box-sizing: border-box;
  position: fixed;
  z-index: 9999999;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  background-color: $gray-900;
  display: flex;
  align-items: center;
  color: #fff;
  padding: 12px 20px;
  border-radius: 12px;
  animation: fade-in 0.3s ease-in-out;
  width: max-content;
  min-height: 60px;
  @include heading-lg;
  &.is-error {
    background-color: $alert-red;
  }
}

@keyframes fade-in {
  0% {
    opacity: 0;
    transform: translateX(-50%) translateY(0);
  }
  100% {
    opacity: 1;
    transform: translateX(-50%) translateY(-50%);
  }
}
</style>