<template>
  <div>
    <login-form class="account-login-form" :callback="callback"></login-form>
  </div>
</template>

<script setup>
import LoginForm from '@/components/login-form/index.vue'
function callback() {
  window.location.reload()
}
</script>
<style scoped lang="scss">
.account-login-form {
  margin: auto;
}
</style>