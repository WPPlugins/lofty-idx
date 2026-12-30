<template>
  <div class="lofty-home-valuation-step2">
    <div class="home-map-container">
      <StepMap :address="address"></StepMap>
    </div>
    <div class="lofty-property-form">
      <div v-if="!isMobile" class="step2-title">{{step2.title}}</div>
      <div v-if="!isMobile" class="step2-desc">{{step2.desc}}</div>
      <div class="form-wrap">
        <div class="form-name">
          <div class="input-wrapper">
            <input v-model="form.firstName" :placeholder="`First Name${step2.nameRequired ?' *':''}`" type="text">
          </div>
          <div class="input-wrapper">
            <input v-model="form.lastName" :placeholder="`Last Name${step2.nameRequired ?' *':''}`" type="text">
          </div>
        </div>
        <div class="input-wrapper">
          <input v-model="form.account" inputmode="email" :class="{error: formError.accountMsg}" placeholder="Email *" class="mt10" type="text">
          <span v-show="formError.accountMsg">{{ formError.accountMsg }}</span>
        </div>
        <div class="input-wrapper">
          <input v-model="form.phoneNumber" inputmode="tel" :class="{error: formError.phoneNumberMsg}" placeholder="Phone *" class="mt10" type="text">
          <span v-show="formError.phoneNumberMsg">{{ formError.phoneNumberMsg }}</span>
        </div>
        <div v-if="disclaimer" class="policy-para">
          <Checkbox v-model="agreePolicy"/>
          <span v-html="disclaimer" class="policy-text"></span>
        </div>
        <div class="lofty-btn next-btn" :class="{disabled: nextDisabled}" @click="verify">Next</div>
      </div>
    </div>
  </div>
</template>

<script setup>
import http from '@/api';
import { recaptchaHeaders } from '@/common/recaptcha.js';
import StepMap from './StepMap.vue';
import Checkbox from '@/components/checkbox/index.vue';
import { showSignIn } from "@/common/sign-log/index.js";
import { userState } from "@/common/sign-log/user.js";
import util, { isMobile } from "@/util/index.js";
import { leadTypes } from "@/const";
import { sanitizeDisclaimer } from "@/util/sanitize.js";
const { step2, address, unit} = defineProps({ step2: Object, address: String, unit:String})

// disclaimerHtml is the cleaned copy (entities decoded, only <a> kept), the same one the
// register popup renders. `disclaimer` is the raw editor markup: an <a> typed as text is
// stored escaped there and would show as source (AM-642527). Kept only as a fallback.
// Rendered with v-html: keep links only (VRP-1750).
const disclaimer = sanitizeDisclaimer(userState.commonData.disclaimerHtml || userState.commonData.disclaimer || '')
const disclaimerRequired = userState.commonData.disclaimerRequired ?? true
const emits = defineEmits(['next'])
const agreePolicy = ref(false)
const nextDisabled = computed(()=>{
  const nameInput = step2.nameRequired && (!form.firstName || !form.lastName);
  return (disclaimer && disclaimerRequired && !agreePolicy.value) || !form.account || !form.phoneNumber || nameInput
})
const form = reactive({
  firstName: '',
  lastName: '',
  account: '',
  phoneNumber: ''
})
const formError = reactive({
  accountMsg: '',
  phoneNumberMsg: ''
})
const emailReg = /^([a-z0-9]+\+)?[a-z0-9.'\-_]+@[a-z0-9\-_]+\.[a-z0-9.\-]+$/i;
const phoneReg = /^\d{3}-?\d{3}-?\d{4}$/;

async function submit() {
  const data = { account: form.account }
  // POST so a "+" in the email reaches the backend intact (the PHP proxy forwards
  // query values unencoded, and the backend decodes "+" as a space).
  const res = await http.post('/register/hasUser', {data})
  if(res.status.code === 210003) {
    showSignIn(()=>{
      next()
    }, form.account, 'login')
    util.toast(res.status.msg, 3000)
  } else {
    register()
  }
}
function next() {
  emits('next')
}
async function register() {
  const res = await http.get(`/register/phoneValidate?phoneNumber=${form.phoneNumber}`)
  if(res.status.code === 0) {
    const data = {
      firstName: form.firstName,
      lastName: form.lastName,
      account: form.account,
      phoneNumber: form.phoneNumber,
      roles: leadTypes.Seller,
      ...(disclaimer ? { agreementInfo: { consentGiven: agreePolicy.value } } : {})
    }
    const res = await http.post(`/register/leadRegister`, { data, headers: await recaptchaHeaders() })
    if (res.data?.user) {
      util.toast('Registered Successfully', 2000)
      await userState.getCommonInfo()
      next()
    }
  } else {
    formError.phoneNumber = res.status.msg
    resetError()
  }
}
function verify() {
  if(nextDisabled.value) {
    return;
  }
  if(!emailReg.test(form.account)) {
    formError.accountMsg = 'Email invalid'
    resetError()
    return;
  }
 if(!phoneReg.test(form.phoneNumber)) {
    formError.phoneNumberMsg = 'Please enter a valid phone number format.'
    resetError()
    return
  }
  submit()
}

function resetError() {
  setTimeout(()=>{
    Object.keys(formError).forEach((key) => {formError[key] = ''});
  }, 3000)
}
</script>
<style lang="scss">
.lofty-home-valuation-step2 {
  display: flex;
  margin-top: 50px;
  padding: 0 40px 40px 40px;
  position: relative;
  z-index: 12;
  @include media-600 {
    margin-top: 20px;
    flex-wrap: wrap;
    padding: 0 15px 40px 15px;
  }
  .home-map-container {
    width: 50%;
    position: relative;
    min-height: 500px;
    @include media-600 {
      width: 100%;
      height: 200px;
      order: 2;
      min-height: unset;
    }
  }
  .lofty-property-form {
    width: 50%;
    background: #fff;
    color: rgba(80, 80, 80, 1);
    padding: 30px;
    @include media-600 {
      width: 100%;
      order: 1;
      padding: 15px;
    }
    .step2-title {
      margin-top: 10px;
      font-size: 34px;
      font-family: var(--lofty-font-bold);
      color: rgba(25, 25, 25, 1);
    }
    .step2-desc {
      margin-top: 20px;
    }
  }
}
.form-wrap {
  margin-top: 20px;
  @include media-600 {
    height: fit-content;
    margin-top: 0;
  }
  > input {
    display: block;
    width: 100%;
  }
  input {
    width: 100%;
    height: 50px;
    border: rgba(218, 218, 218, 1) solid 1px;
    padding-left: 10px;
    font-size: 16px;
    color: rgba(25, 25, 25, 1);
    font-family: var(--lofty-font-regular);
    outline: none;
    transition: border-color 0.3s ease;
    border-radius: 0;
    &:focus, &:hover {
      border-color: #111;
      border-radius: 0;
    }
    @include media-600 {
      margin-top: 5px;
    }
  }
  input::placeholder {
    color: rgba(168, 168, 168, 1);
    font-size: 14px;
  }
  input.error {
    border-color: #fb4444;
    margin-bottom: 5px;
  }
  input.error + span{
    color: #fb4444;
    font-size: 12px;
    margin-bottom: 5px;
    display: block;
  }
}
.form-name {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  @include media-600 {
    gap: 0;
  }
  .input-wrapper {
    flex: 1;
    @include media-600 {
      width: 100%;
      flex: unset;
    }
  }
}
.policy-para {
  margin-top: 20px;
  display: flex;
  max-height: 240px;
  overflow: auto;
  @include media-600 {
    margin-top: 10px;
  }
  .policy-text {
    margin-left: 10px;
    font-size: 12px;
    line-height: 18px;
    font-family: var(--lofty-font-regular);
    color: rgba(80, 80, 80, 1);
    position: relative;
    bottom: 3px;
  }
}
.next-btn {
  margin-top: 30px;
  height: 50px;
  line-height: 50px;
  font-size: 16px;
}
</style>