import '@/styles/global.scss';
import { createApp } from 'vue';
import Page from './index.vue';
import Login from './login.vue';
import { userState } from '@/common/sign-log/user.js'

userState.checkLogin(()=>{
    if(userState.loginStatus) {
        createApp(Page).mount('#lofty-app')
    } else {
        createApp(Login).mount('#lofty-app')
    }
})

