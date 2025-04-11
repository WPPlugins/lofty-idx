<template>
  <div>
    <div class="lofty-detail-title">ACCOUNT</div>
    <div class="lofty-form-panel">
      <div class="info-form">
        <div class="form-title">Personal Info</div>
        <div class="form-wrap">
          <div class="form-name">
            <div class="input-wrapper">
              <input v-model="form.firstName" placeholder="First Name" type="text" :class="{error: formError.firstName}">
              <span v-show="formError.firstName">Please fill out this field.</span>
            </div>
            <div class="input-wrapper">
              <input v-model="form.lastName" placeholder="Last Name" type="text" :class="{error: formError.lastName}">
              <span v-show="formError.lastName">Please fill out this field.</span>
            </div>
          </div>
          <div class="input-wrapper">
            <input v-model="form.phoneNumber" inputmode="tel" :class="{error: formError.phone}" placeholder="Phone Number" class="mt20" type="text">
            <span v-show="formError.phone">{{ formError.phoneMsg }}</span>
          </div>
          <input v-model="form.account" readonly disabled class="mt20" type="text">
        </div>
      </div>
      <div class="info-form">
        <div class="form-title">Login Info Settings</div>
        <div class="form-wrap">
          <div class="input-wrapper">
            <input v-model="form.password"
                   :class="{error: formError.passwordRequire && !form.password}"
                   type="password" placeholder="Current Password">
            <span v-show="formError.passwordRequire && !form.password">Please fill out this field.</span>
          </div>
          <div class="input-wrapper">
            <input v-model="form.newPassword"
                   :class="{error: formError.passwordRequire && formError.newPassword}"
                   class="mt20" placeholder="New Password" type="password">
            <span v-show="formError.passwordRequire && formError.newPassword">{{ passwordValidate }}</span>
          </div>
          <div class="input-wrapper">
            <input v-model="form.confirmPassword"
                   :class="{error: formError.passwordRequire && formError.confirmPassword}"
                   class="mt20" placeholder="Confirm New Password" type="password">
            <span v-show="formError.passwordRequire && formError.confirmPassword">{{ passwordValidate }}</span>
          </div>
        </div>
      </div>
    </div>
    <div class="lofty-btn update-button" :class="{disabled: !canUpdate}" @click="verifyInfo">Update</div>
  </div>
</template>

<script setup>
import { userState } from "@/common/sign-log/user";
import http from "@/api/index.js";
import util from "@/util/index.js";

const emits = defineEmits(['refresh'])
const user = userState.getUser();
const canUpdate = computed(()=>{
  const formChange = form.firstName !== user.firstName || form.lastName !== user.lastName || form.phoneNumber !== user.phoneNumber;
  const passwordChange = form.password && form.newPassword && form.confirmPassword;
  return formChange || passwordChange;
});

const form = reactive({
  account: user.account,
  firstName: user.firstName,
  lastName: user.lastName,
  phoneNumber: user.phoneNumber,
  password: '',
  newPassword: '',
  confirmPassword: '',
})

const formError = reactive({
  firstName: false,
  lastName: false,
  phone: false,
  phoneMsg: 'Please enter your phone number',
  password: false,
  newPassword: false,
  confirmPassword: false,
  passwordRequire: false
})

function resetError() {
  setTimeout(()=>{
    Object.keys(formError).forEach((key) => {formError[key] = false});
  }, 3000)
}
async function verifyInfo() {
  if(!canUpdate.value) {
    return
  }
  if(!form.firstName) {
    formError.firstName = true
    resetError()
    return
  }
  if(!form.lastName) {
    formError.lastName = true
    resetError()
    return
  }
  if(!form.phoneNumber) {
    formError.phone = true
    formError.phoneMsg = 'Please enter your phone number'
    resetError()
    return
  }
  if(/^\d{3}-?\d{3}-?\d{4}$/.test(form.phoneNumber)) {
    const res = await http.get(`/register/phoneValidate?phoneNumber=${form.phoneNumber}`)
    if(res.status.code === 0) {
      submit()
    } else {
      formError.phone = true
      formError.phoneMsg = res.status.msg
    }
  } else {
    formError.phone = true
    formError.phoneMsg = 'Please enter a valid phone number format.'
  }
  resetError()
}
const regex = /^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d\-\/:;()$&@".,?!'\[\]{}#%^*+=_|~<>€£¥·]{6,20}$/;
const passwordValidateMsg = 'The password must be between 6-20 characters, have both numbers and letters, and no spaces. The following special characters are supported:-/:;()$&@\\".,?!\'[]{}#%^*+=_|~<>€£¥·'
const passwordNotSameMsg = 'Please enter the same password as the former'
const passwordValidate = ref(passwordValidateMsg)

function verifyPassword() {
  formError.passwordRequire = true
  if(!form.password) {
    formError.password = true
    resetError()
    return
  }
  if(!form.newPassword || !regex.test(form.newPassword)) {
    formError.newPassword = true
    passwordValidate.value = passwordValidateMsg
    resetError()
    return
  }
  if(!form.confirmPassword || !regex.test(form.confirmPassword)) {
    formError.confirmPassword = true
    passwordValidate.value = passwordValidateMsg
    resetError()
    return
  }
  if(form.confirmPassword !== form.newPassword) {
    formError.confirmPassword = true
    passwordValidate.value = passwordNotSameMsg
    resetError()
    return
  }
  updateProfile()
}
function submit() {
  const { password, newPassword, confirmPassword } = form
  if(password || newPassword || confirmPassword) {
    verifyPassword()
  } else {
    updateProfile()
  }
}

async function updateProfile() {
  await util.addScript(LoftyIdxUtils.public_url("js/md5.min.js"), true);
  const data = {
    firstName: form.firstName,
    lastName: form.lastName,
    phoneNumber: form.phoneNumber
  }
  if(form.password) {
    data.password = window.md5(form.password)
    data.newPassword = window.md5(form.newPassword)
  }
  const res = await http.post('/lead/profile/update', { data })
  if(res.status.code === 0) {
    util.toast('Update Successfully', 3000)
    emits('refresh')
  } else {
    util.toast(res.status.msg, 3000)
  }
}

</script>
<style lang="scss">
.lofty-form-panel {
  display: flex;
  flex-wrap: wrap;
  margin-top: 30px;
  gap: 20px;
  .info-form {
    width: calc(50% - 10px);
    @include media-600 {
      width: 100%;
    }
  }
  .form-title {
    font-size: 18px;
    font-family: var(--lofty-font-regular);
    font-weight: 600;
    margin-bottom: 20px;
    @include media-600 {
      margin-bottom: 15px;
    }
  }
  .form-wrap {
    background: rgba(218, 218, 218, 0.3);
    height: 270px;
    padding: 40px;
    @include media-600 {
      height: fit-content;
      padding: 20px;
    }
    > input {
      display: block;
      width: 100%;
    }
    input {
      width: 100%;
      height: 50px;
      border: rgba(218, 218, 218, 1) solid 1px;
      border-radius: 0;
      padding-left: 10px;
      font-size: 16px;
      color: rgba(25, 25, 25, 1);
      font-family: var(--lofty-font-regular);
      outline: none;
      transition: border-color 0.3s ease;
      &:focus {
        border-color: #111
      }
    }
    input::placeholder {
      color: rgba(168, 168, 168, 1);
      font-size: 14px;
    }
    input[readonly] {
      background-color: #f0f0f0;
      color: #949494;
      cursor: no-drop;
    }
    input.error {
      border-color: #fb4444;
    }
    input.error + span{
      color: #fb4444;
      font-size: 12px;
    }
  }
  .form-name {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    .input-wrapper {
      flex: 1;
      @include media-600 {
        width: 100%;
        flex: unset;
      }
    }
  }
  .mt20 {
    margin-top: 20px;
  }
}
.update-button {
  margin: 40px auto;
  width: 400px;
  height: 50px;
  font-size: 16px;
  line-height: 50px !important;
  font-family: var(--lofty-font-mon-regular);
  @include media-600 {
    width: 100%;
    margin-top: 20px;
  }
}
</style>