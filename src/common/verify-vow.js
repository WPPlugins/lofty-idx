import { getQueryParams } from "@/util/index.js";
import http from '@/api/index.js';
import { userState } from "@/common/sign-log/user.js";


/**
 * mls合规——验证邮件的逻辑
 **/
export const autoVow = async () => {
    const obj = getQueryParams();
    if (!obj.vowVerify) {
        return;
    }
    let res = null;
    if (obj.vowToken) {
        // VRP-1382: links sent since homethy VRP-1382 carry a server-side vowToken (30 days).
        res = await http.get('/register/vow-token-login', { data: { vowToken: obj.vowToken } });
    } else if (obj.leadUserId) {
        // Older links: AES lead id, accepted while the backend legacy switch is on.
        res = await http.get(`/register/user-login/${obj.leadUserId}`, { data: {
                vowVerify: true
            }
        })
    }
    if (res && res.data && res.data.user) {
        userState.user.value = res.data.user
        if (res.data.user.vowListingStatus) {
            setTimeout(()=>{
                window.location.href = `${location.origin}/${location.pathname}`
            }, 1000)
        }
    }
}