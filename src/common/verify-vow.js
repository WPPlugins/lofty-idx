import { getQueryParams } from "@/util/index.js";
import http from '@/api/index.js';
import { userState } from "@/common/sign-log/user.js";


/**
 * mls合规——验证邮件的逻辑
 **/
export const autoVow = async () => {
    const obj = getQueryParams();
    if(obj.leadUserId && obj.vowVerify) {
        const res = await http.get(`/register/user-login/${obj.leadUserId}`, { data: {
                vowVerify: true
            }
        })
        if (res.data.user) {
            userState.user.value = res.data.user
            if (res.data.user.vowListingStatus) {
               setTimeout(()=>{
                   window.location.href = `${location.origin}/${location.pathname}`
               }, 1000)
            }
        }
    }
}