<template>
  <pop ref="popRef" :on-close="close">
      <div v-show="type==='register'" class="lofty-sign-form">
        <p class="sign-title">{{ title }}</p>
        <input v-model="form.firstName" type="text" class="input-item" placeholder="First Name" name="firstName" maxlength="30">
        <input v-model="form.lastName" type="text" class="input-item" placeholder="Last Name" name="lastName"  maxlength="30">
        <input v-model="form.account" type="text" class="input-item" :class="{'lofty-error-field': error.account}" placeholder="Email*" name="account" maxlength="300">
        <p v-show="error.account" class="lofty-error-msg">{{error.account}}</p>
        <input v-model="form.phoneNumber" type="tel" class="input-item" :class="{'lofty-error-field': error.phoneNumber}" placeholder="Phone* (Used as your password)" name="phoneNumber">
        <p v-show="error.phoneNumber" class="lofty-error-msg">{{error.phoneNumber}}</p>
<!--        <Select v-model:value="form.roles" class="input-item select-role" placeholder="please select your role" :clearable="false" multiple>-->
<!--          <Option v-for="item in roleList" :key="item.value" :label="item.label" :value="item.value"></Option>-->
<!--        </Select>-->
        <button class="submit-button create-account" @click="register">Create Account</button>
        <p class="or">OR</p>
        <button class="submit-button login-button" @click="type='login'">Login</button>
     </div>

      <div v-show="type==='login'" class="lofty-sign-form">
        <p class="sign-title">{{ title }}</p>
        <input v-model="form.account" type="text" class="input-item" placeholder="Email*" name="account" maxlength="300">
        <p v-show="error.account" class="lofty-error-msg" :class="{'lofty-error-field': error.account}">{{error.account}}</p>
        <input v-model="form.password" type="password" class="input-item" placeholder="Password*" name="password">
        <p v-show="error.password" class="lofty-error-msg" :class="{'lofty-error-field': error.password}">{{error.password}}</p>
        <button class="submit-button login-button" @click="login">Login</button>
        <p class="or">OR</p>
        <button class="submit-button create-account" @click="type='register'">Create Account</button>
      </div>
  </pop>
</template>
<script setup>
import util, { getQueryParams } from "@/util"
import { userState } from './user.js'
import http from '@/api';
import pop from '@/components/pop/index.vue';
const popRef = ref(null)
const type = ref('register')
const title = computed(()=> type.value === 'register' ? 'Sign Up': 'Sign In')
const { callback } = defineProps({
  callback : Function
})
const form = ref({
  firstName: '',
  lastName: '',
  account: '',
  phoneNumber: '',
  password: '',
  roles: []
})
const error = ref({
  account: '',
  phoneNumber: '',
  password: ''
})
let role = '2'
if(window.location.href.includes('sold-listing')) {
  role = '1'
}
function getRole() {
  let role = '2'
  if(window.location.href.includes('sold-listing')) {
    role = '1'
  }
  if(isRenter()) {
    role = '5'
  }
  return role
}
function isRenter() {
  return [...document.querySelectorAll("span.lofty-value")].find(span => span.textContent.trim() === "For Rent")
}
const roleList = [
  {value: 1, label: 'Seller'},
  {value: 2, label: 'Buyer'},
  {value: 5, label: 'Renter'},
  {value: 6, label: 'Investor'},
  {value: 7, label: 'Agent'},
  {value: 8, label: 'Homeowner'},
  {value: 9, label: 'Landlord'}
]
let timeout = 0
const errorMsg = "Please fill out this field.";
const emailReg = /^([a-z0-9]+\+)?[a-z0-9\.\'\-_]+@[a-z0-9\-_]+\.[a-z0-9\.\-]+$/i;
const phoneReg = /^\d{3}-?\d{3}-?\d{4}$/;
async function register() {
  if(verifyEmail() && verifyPhone()) {
    const res = await http.get(`/register/phoneValidate?phoneNumber=${form.value.phoneNumber}`)
    if(res.status.code === 0) {
      const data = {
        firstName: form.value.firstName,
        lastName: form.value.lastName,
        account: form.value.account,
        phoneNumber: form.value.phoneNumber,
        roles: getRole()
      }
      const res = await http.post(`/register/leadRegister`, { data })
      if (res.data?.user) {
        userState.setUser(res.data.user)
        util.toast('Registered Successfully', 3000)
        popRef.value.hide()
        popRef.value.$el.parentNode.remove()
        callback && callback()
      } else if (res.status.code === 210003) {
        util.toast(res.status.msg, 3000)
        type.value = 'login'
      }
    } else {
      error.value.phoneNumber = res.status.msg
      resetError()
    }
  }
}
async function login() {
  if(verifyEmail() && verifyPassword()) {
    await util.addScript(LoftyIdxUtils.public_url("js/md5.min.js"), true);
    const data = {
      account: form.value.account,
      password: window.md5(form.value.password)
    }
    const res = await http.post(`/register/login-wp`, { data })
    if(res.data?.user) {
      userState.setUser(res.data.user)
      util.toast('Login Successfully', 3000)
      callback && callback()
      popRef.value.hide()
      popRef.value.$el.parentNode.remove()
    }
  }
}
function verifyEmail() {
  const { account } = form.value
  error.value.account = !account ? errorMsg : (!emailReg.test(account)? 'Email invalid' : '')
  resetError()
  return emailReg.test(account)
}
function verifyPhone() {
  const { phoneNumber } = form.value
  error.value.phoneNumber = !phoneNumber ? errorMsg : (!phoneReg.test(phoneNumber)? 'Phone invalid' : '')
  resetError()
  return phoneReg.test(phoneNumber)
}
function verifyPassword() {
  const { password } = form.value
  error.value.password = !password ? errorMsg : ''
  resetError()
  return !!password
}
function resetError() {
  clearTimeout(timeout)
  timeout = setTimeout(()=>{
    error.value = {
      account: '',
      phoneNumber: '',
      password: ''
    }
  }, 2000)
}
function close() {
  util.setStorage("no_popup", 1, 1000 * 60 * 60);
  popRef.value.$el.parentNode.remove()
}
onMounted(()=>{
  popRef.value.open();
})
</script>
<style scoped lang="scss">
.sign-title {
  font-size: 16px;
  font-weight: 500;
  line-height: 20px;
  margin-bottom: 0;
}
.lofty-sign-form {
  background: #fff;
  width: 420px;
  min-height: 300px;
  padding: 30px;
  @media (max-width: 600px) {
    width: 350px;
    padding: 15px;
    margin: 0 auto;
  }
  .input-item {
    margin-top: 20px;
    border: 1px solid #dadada;
    height: 40px;
    width: 100%;
    padding: 10px;
    box-sizing: border-box;
  }
  .select-role {
    padding: 0;
  }
  .lofty-error-field {
    border-color: red;
  }
  .lofty-error-msg {
    margin: 5px 0 0 0;
    line-height: 15px;
    font-size: 14px;
    color: #fb4444;
  }
  .submit-button {
    height: 40px;
    font-size: 14px;
    font-weight: 400;
    line-height: 38px;
    text-align: center;
    margin-top: 20px;
    border: 0;
    width: 100%;
    padding: 0;
    cursor: pointer;
  }
  .create-account {
    color: #ffffff;
    background: #000;
  }
  .login-button {
    border: 1px solid #000;
    margin-top: 15px;
    color: #111111;
    background: #fff;
  }
  .or {
    margin: 15px 0 0;
    font-size: 14px;
    font-weight: 400;
    text-align: center;
    color: #8b93a7;
    line-height: 17px;
  }
}
</style>