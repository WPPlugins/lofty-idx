<template>
  <div class="lofty-md-reset-password standard">
    <div class="container">
      <template v-if="resetComplete">
        <img class="logo login-logo" alt=""
          src="//cdn.chime.me/image/fs/sitebuild/site-cms/md-reset-password/standard/w260_login-logo.png">
        <p class="title">PASSWORD RESET</p>
        <p class="subTitle">Your password has been changed successfully.</p>
        <div class="secondary-subTitle subTitle">Please sign in with your new password.</div>
      </template>
      <template v-else>
        <img class="reset-logo" style=""
          src="//cdn.chime.me/image/fs/sitebuild/site-cms/standard/reset-password/w260_reset-pwd.png" alt="">
        <p class="title">CREATE A NEW PASSWORD</p>
        <p class="subTitle">Please enter and confirm a new password</p>
        <form novalidate="" class="reset-form">

          <Input v-model:value="form.newPassword" type="password" name="newPassword" aria-label="newPassword"
            placeholder="New Password" maxlength="300" autocomplete="off" @blur="onVerifyPassword" />
            <p class="lofty-error-msg" v-if="state.newPasswordMsg">{{ state.newPasswordMsg }}</p>
          <Input v-model:value="form.rePassword" type="password" name="rePassword" aria-label="rePassword"
            placeholder="Re-enter Your New Password" maxlength="300" autocomplete="off" @blur="onVerifyPassword" />
          <div class="shell">
            <p class="lofty-error-msg" v-if="state.errorMsg">{{ state.errorMsg }}</p>
          </div>
          <div class="submit-box submit lofty-btn" @click="onReset">Reset</div>
        </form>
      </template>
      <p class="contact">Contact Us: <a href="mailto:support@lofty.com" rel="noopener noreferrer">support@lofty.com</a>
      </p>
    </div>
    <div class="footer" style="">Powered by Lofty Inc.</div>
  </div>
</template>

<script setup>
import Input from '@/components/input/index.vue';
import { isPasswordValid } from '@/common/reg-verify.js';
import http from '@/api';
import util from '@/util';

const params = util.getQueryParams();
// AM-629501: `account` is an email and may contain URL-special characters
// ("+" etc.). URLSearchParams decodes "+" to a space, so read `account`
// from the raw search string and decode it ourselves.
const getRawAccount = () => {
  const match = (window.location.search || '').match(/[?&]account=([^&]*)/);
  if (!match) {
    return '';
  }
  try {
    return decodeURIComponent(match[1]);
  } catch (e) {
    return match[1];
  }
};
const account = getRawAccount();
const state = reactive({
  errorMsg: `` ,// Email invalid
  newPasswordMsg: ``
});
const resetComplete = ref(false);
const form = reactive({
  newPassword: '',
  rePassword: ''
});
function onVerifyPassword() {
  if(!form.newPassword){
    setNewPasswordError('Please fill out this field.');
    return;
  }
  if (!isPasswordValid(form.newPassword)) {
    setError(`The password must be between 6-20 characters, have both numbers and letters, and no spaces. The following special characters are supported:-/:;()$&@".,?!'[]{}#%^*+=_|~<>€£¥·`);
    return;
  }
  if(!form.rePassword){
    setError('Please fill out this field.');
    return;
  }
  
  if (form.newPassword !== form.rePassword) {
    setError('The passwords you entered do not match, please try again.');
    return;
  }
  return true;
}

const setNewPasswordError = (msg) => {
  state.newPasswordMsg = msg || 'Password invalid';
  setTimeout(()=>{
    state.newPasswordMsg = '';
  }, 3000);
}

const setError = (msg) => {
  state.errorMsg = msg || 'Password invalid';
  setTimeout(()=>{
    state.errorMsg = '';
  }, 3000);
}

const onReset = async () => {
  if(!onVerifyPassword()) {
    return;
  }
  await util.addScript(LoftyIdxUtils.public_url("js/md5.min.js"), true);
  const res = await http.post(`/lead/password/reset`, {
    data: {
      newPwd: window.md5(form.newPassword),
      encodeSiteId: params.siteId,
      account,
      time: params.time
    }
  });
  if(res.status.code === 0){
    resetComplete.value = true;
    return;
  }
  setError(res.status.msg);
}

</script>

<style lang="scss">
@use "@/styles/media" as *;

.lofty-md-reset-password {
  .container {
    padding: 50px 0 80px;
    display: flex;
    flex-direction: column;
    align-items: center;

    .reset-logo {
      height: 127px;
    }

    .login-logo {
      height: 113px;
    }

    .title {
      font-size: 23px;
      line-height: 26px;
      color: #000000;
      margin: 36px 0;
    }

    .subTitle {
      font-size: 15px;
      color: #505050;
      line-height: 20px;
    }
    .secondary-subTitle{
      padding: 10px 0 40px;
    }

    .reset-form {
      width: 300px;

      .hasCustomError {
        .mg-error {
          display: none;
        }
      }

      .input_container {
        margin-top: 20px;
        border: 1px solid #c6c6c6;
        line-height: 40px;
        width: 100%;
        height: 40px;
        border-radius: 3px;
        box-shadow: inset 0 2px 4px 0 rgba(0, 0, 0, 0.1);
        .input{
          padding: 0;
        }
      }

      .submit-box {
        margin-top: 20px;
        border-radius: 3px;
      }

      .error-msg {
        width: 100%;
        font-size: 13px;
        text-align: center;
        color: #ff2727;
      }
    }

    .login-button {
      width: 125px;
      height: 40px;
      line-height: 40px;
      margin-top: 40px;
      border-radius: 3px;
    }

    .contact {
      margin-top: 30px;
      font-size: 14px;
      color: #a1a1a1;

      a {
        color: #1daaf0;
        text-decoration: none;
      }
    }

    .lofty-error-msg {
      margin: 5px 0 0 0;
      line-height: 15px;
      font-size: 12px;
      color: #fb4444;
      text-align: left;
    }
  }

  .footer {
    text-align: center;
    margin-top: 20px;
    color: #a1a1a1;
    font-size: 14px;
  }
}
</style>