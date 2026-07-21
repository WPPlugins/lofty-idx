import { userState } from './user.js';
import SignLog from "./index.vue";
import PopMgr from '@/components/pop/popMgr.js';

export default function checkLogin(callback) {
    if (userState.loginStatus.value && typeof callback === 'function') {
      callback();
    } else {
      showSignIn(callback);
    }
}

export function showSignIn(callback, account = '', formType = 'register') {
    let ins;
    function onClose() {
      ins?.unMountSelf();
    }
    ins = PopMgr.create(SignLog, { callback, account, formType, onClose });
}
