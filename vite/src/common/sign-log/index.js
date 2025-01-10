import { userState } from './user.js';
import SignLog from "@/common/sign-log/index.vue";
import { createApp } from 'vue'


export default function checkLogin(callback) {
    return new Promise((resolve, reject) => {
        const loginStatus = userState.getLoginStatus()
        if (loginStatus && callback) {
            callback()
        } else {
            showSignIn(callback)
        }
    })
}
export function showSignIn(callback) {
    const div = document.createElement('div')
    document.body.appendChild(div)
    createApp(SignLog, { callback }).mount(div)
}
