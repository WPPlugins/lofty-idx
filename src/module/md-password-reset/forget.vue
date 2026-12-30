<template>
    <div class="lofty-md-forgot-password standard">
        <div class="forgot-password-box">
            <div class="send-email-result" v-if="hasSendEmail"><img class="email-img" alt=""
                    src="https://static.chimeroi.com/home/images/forgot-pwd/resend.png">
                <div class="title">PASSWORD RESET</div>
                <div class="desc">
                    <p>Email has been sent successfully!</p>
                    <p>If you haven't received our email, please check your spam folder, or click:</p>
                </div>
                <div class="resend-btn lofty-btn" @click="hasSendEmail=false">Resend</div>
            </div>
            <div class="forgot-password" v-else> <img class="lock-img" alt=""
                    src="https://static.chimeroi.com/home/images/forgot-pwd/send.png">
                <div class="title">RESET YOUR PASSWORD</div>
                <div class="desc">Enter your email address and we'll send you a link to reset your password.</div>
                <form novalidate="" class="email-form">
                    <EmailSuggestion v-model:value="form.email" type="email" :class="{'lofty-error-field': state.errorMsg}" name="email" aria-label="email" placeholder=""
                        maxlength="300" autocomplete="off" @blur="onVerifyEmail" />
                    <div class="lofty-error-msg" v-if="state.errorMsg">{{state.errorMsg}}</div>
                    <div class="submit lofty-btn" @click="onSendEmail">Send Email</div>
                </form>
            </div>
            <div class="contact-us">Contact Us: <a class="lofty-a-link" href="mailto:support@lofty.com"> support@lofty.com</a></div>
        </div>
        <div class="footer"> Powered by <a href="https://lofty.com/" target="_blank" rel="noopener">Lofty Inc.</a> Copyright {{ state.year }}. All
            Rights Reserved.</div>
    </div>
</template>

<script setup>
// import Input from '@/components/input/index.vue';
import EmailSuggestion from '@/components/email-suggestion/index.vue';

import { isEmailValid } from '@/common/reg-verify.js';
import http from '@/api';
const hasSendEmail = ref(false);
const state = reactive({
    errorMsg: '', // Email invalid,
    loading: false,
    year: new Date().getFullYear()
});
const form = reactive({
    email: ''
});

const setError = (msg) => {
    state.errorMsg = msg || 'Email invalid';
    setTimeout(()=>{
        state.errorMsg = '';
        state.loading = false;
    }, 3000);
}

const onVerifyEmail = () => {
    let email = form.email.trim();
    if(!email){
        setError('Please fill out this field.');
        return;
    }
    if(!isEmailValid(email)) {
        setError();
        return;
    }
    return true;
}
const onSendEmail = async () => {
    let email = form.email.trim();
    if(!onVerifyEmail(email)){
        return;
    }
    if(state.loading) return;
    state.loading = true;
    try{
        // Send the email in the JSON body: the PHP proxy runs sanitize_text_field on query
        // params, which strips %xx sequences ("@" / "+" in an encoded email) and leaves the
        // email in access logs.
        const res = await http.post('/lead/password/reset/sendmail', { data: { account: email } });
        if(res.status.code === 0){
            hasSendEmail.value = true;
            state.loading = false;
            return ;
        }else if (res.status.code === 600001) {
            setError('We do not have this email in our system, please try again, or registration.');
            return;
        }
        setError(res.status.msg);
    }catch(error){
        setError(error?.message)
        return;
    }
}


// onMounted(async()=>{
//     let res = await http.get('/admin/common/page/router');
//     console.log(res);
// })

</script>

<style lang="scss">
.lofty-md-forgot-password {
    .lofty-a-link{
        color: rgb(76, 132, 255);
    }
    .forgot-password-box {
        padding: 50px 0 80px;
        width: 300px;
        margin: 0 auto;
        text-align: center;

        .forgot-password {
            .lock-img {
                height: 120px;
            }

            .title {
                font-size: 23px;
                margin-top: 36px;
                margin-bottom: 36px;
            }

            .desc {
                font-size: 15px;
                color: #505050;
                line-height: 20px;
            }

            form {
                margin: 17px auto 14px;

                .input_container {
                    margin-top: 20px;
                    border: 1px solid #c6c6c6;
                    line-height: 40px;
                    width: 100%;
                    height: 40px;
                    border-radius: 3px;
                    box-shadow: inset 0 2px 4px 0 rgba(0, 0, 0, 0.1);
                    &.lofty-error-field {
                        border-color: #fb4444;
                    }
                    .input{
                        padding: 0;
                    }
                }
            }

            .lofty-btn {
                margin-top: 20px;
                width: 100%;
                border-radius: 3px;
            }
        }

        .send-email-result{
            .email-img{
                height: 103px;
                display: block;
                margin: 0 auto;
            }
            .title{
                font-size: 23px;
                margin-top: 36px;
                margin-bottom: 36px;
            }
            .desc {
                font-size: 15px;
                color: #505050;
                line-height: 20px;
            }
            .resend-btn{
                font-size: 14px;
                width: 110px;
                border-radius: 3px;
                margin: 40px auto 0;
            }
        }

        .contact-us {
            margin-top: 30px;
            font-size: 14px;
            color: #a1a1a1;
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
        color: #a1a1a1;
        margin-top: 20px;
        text-align: center;

        a {
            color: #1daaf0;
        }
    }
}
</style>