import { getQueryParams } from "@/util/index.js";
import http from '@/api/index.js';
import { userState } from "@/common/sign-log/user.js";

export const autoLogin = async () => {
    const obj = getQueryParams();
    if(obj.isRevisitLead === '1' && obj.data && !userState.loginStatus) {
        const res = await http.get(`/register/alert-user-login`, { data: obj } )
        if (res.data?.user) {
            userState.loginStatus = true
            userState.user = res.data.user
        }
    }
}