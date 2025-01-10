<template>
  <div class="lofty-loadEffect" v-if="loading">
    <span class="dot"></span>
    <span class="dot"></span>
    <span class="dot"></span>
    <span class="dot"></span>
    <span class="dot"></span>
    <span class="dot"></span>
    <span class="dot"></span>
    <span class="dot"></span>
  </div>
</template>

<script setup>
const props=defineProps({
  loading: {
    type: Boolean,
    default: false
  },
})
</script>

<style lang="scss">
.lofty-loadEffect {
  width: 80px;
  height: 80px;
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  .dot {
    display: inline-block;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #191919;
    position: absolute;
    -webkit-animation: load 560ms ease infinite;
  }
}

@-webkit-keyframes load {
  0% {
    opacity: 1;
  }
  100% {
    opacity: 0.2;
  }
}
.lofty-loadEffect .dot:nth-child(1) {
  left: 0;
  top: 50%;
  margin-top: -10px;
}
.lofty-loadEffect .dot:nth-child(2) {
  left: 10px;
  top: 10px;
  -webkit-animation-delay: 80ms;
}
.lofty-loadEffect .dot:nth-child(3) {
  left: 50%;
  top: 0;
  margin-left: -7px;
  -webkit-animation-delay: 160ms;
}
.lofty-loadEffect .dot:nth-child(4) {
  top: 10px;
  right: 10px;
  -webkit-animation-delay: 240ms;
}
.lofty-loadEffect .dot:nth-child(5) {
  right: 0;
  top: 50%;
  margin-top: -10px;
  -webkit-animation-delay: 320ms;
}
.lofty-loadEffect .dot:nth-child(6) {
  right: 10px;
  bottom: 14px;
  -webkit-animation-delay: 400ms;
}
.lofty-loadEffect .dot:nth-child(7) {
  bottom: 4px;
  left: 50%;
  margin-left: -7px;
  -webkit-animation-delay: 480ms;
}
.lofty-loadEffect .dot:nth-child(8) {
  bottom: 14px;
  left: 10px;
  -webkit-animation-delay: 560ms;
}
</style>
