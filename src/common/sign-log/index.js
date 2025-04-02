import { userState } from './user.js';
import SignLog from "./index.vue";
import { createApp } from 'vue'

export default function checkLogin(callback) {
    if (userState.loginStatus.value && typeof callback === 'function') {
      callback();
    } else {
      showSignIn(callback);
    }
}

export function showSignIn(callback, account = '', formType = 'register') {
    const div = document.createElement('div')
    document.body.appendChild(div)
    createApp(SignLog, { callback, account, formType }).mount(div)
}
