<template>
  <div class="style-setting">
    <p class="second-title">BACKGROUND IMAGE</p>
    <ImgUpload v-model="imgUrl"></ImgUpload>
  </div>
</template>

<script setup>
import ImgUpload from '@/components/upload/imgUpload.vue'
const imgUrl = ref('')
const model = defineModel()
watch(imgUrl, ()=>{
  model.value = imgUrl.value
})
model.value = imgUrl.value
</script>

<style scoped lang="scss">
.style-setting {
  .second-title {
    font-size: $font-size-x-small;
    color: $gray-800;
    font-weight: 500;
  }
}
</style>