<template>
  <div class="wrapper" v-if="loading">
<!--    <div class="mask"></div>-->
    <div class="loader">
      <span class="dot"></span>
      <span class="dot"></span>
      <span class="dot"></span>
      <span class="dot"></span>
      <span class="dot"></span>
      <span class="dot"></span>
    </div>
    <p>Loading</p>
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

<style lang="scss" scoped>
@use "@/styles/common/variables" as *;
@use "@/styles/common/mixins" as *;
.wrapper{
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  background-color: $gray-800;
  width: 160px;
  height: 140px;
  color: white;
  border-radius: 12px;

  > p {
    @include body-md;
  }

  .loader {
    width: 40px;
    height: 40px;
    position: relative;
    z-index: 1;
    margin-bottom: 20px;

    .dot {
      display: inline-block;
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background: #fff;
      position: absolute;
      animation: load 500ms ease infinite;
    }

    .dot:nth-child(1) {
      margin-top: 10px;
    }
    .dot:nth-child(2) {
      left: 15px;
      animation-delay: 100ms;
    }
    .dot:nth-child(3) {
      right: 0;
      margin-top: 10px;
      animation-delay: 200ms;
    }
    .dot:nth-child(4) {
      right: 0;
      margin-top: 25px;
      animation-delay: 300ms;
    }
    .dot:nth-child(5) {
      left: 15px;
      margin-top: 35px;
      animation-delay: 400ms;
    }
    .dot:nth-child(6) {
      margin-top: 25px;
      animation-delay: 500ms;
    }
  }

}


@keyframes load {
  0% {
    opacity: 1;
  }
  100% {
    opacity: 0.2;
  }
}
</style>
