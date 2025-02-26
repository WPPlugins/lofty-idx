import { userState } from './user.js';
import SignLog from "./index.vue";
import { createApp } from 'vue'

export default function checkLogin(callback) {
  return userState.checkLogin((loggedIn) => {
    if (loggedIn) {
      callback?.();
    } else {
      showSignIn(callback);
    }
  });
}

export function showSignIn(callback, account = '') {
    const div = document.createElement('div')
    document.body.appendChild(div)
    createApp(SignLog, { callback, account }).mount(div)
}
