import http from '@/api'
import util from "@/util/index.js";


/**
 * mls合规——发送验证邮件的逻辑
 **/
export default async function (callback) {
    const res = await http.post('/lead/operate/sendVowVerifyEmail', { data: {
            wordpressLinkUrl: window.location.href,
        }
    })
    if(res.status.code === 0) {
        util.toast('We have sent you a verification code to your email. Please check.', 3000)
        if (typeof callback === 'function') {
            callback(res)
        }
    }
}