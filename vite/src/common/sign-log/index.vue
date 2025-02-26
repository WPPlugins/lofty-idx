<template>
  <pop ref="popRef" :on-close="close">
    <login-form :callback="afterLogin" :account="account"></login-form>
  </pop>
</template>
<script setup>
import LoginForm from '@/components/login-form/index.vue';
import pop from '@/components/pop/index.vue';
import util from "@/util/index.js";
const popRef = useTemplateRef('popRef')

const { callback, account } = defineProps({ callback : Function, account: String })
function afterLogin() {
  if(callback) {
    callback()
  }
  popRef.value.hide()
  popRef.value.$el.parentNode.remove()
}
function close() {
  util.setStorage("no_popup", 1, 1000 * 60 * 60);
  popRef.value.$el.parentNode.remove()
}

onMounted(()=>{
  popRef.value.open();
})
</script>