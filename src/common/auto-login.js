import { getQueryParams, isQueryFlag } from "@/util/index.js";
import http from '@/api/index.js';
import { userState } from "@/common/sign-log/user.js";

/**
* 带票登录的逻辑
**/
export const autoLogin = async () => {
    const obj = getQueryParams();
    const { isRevisitLead, isPopup } = obj
    if(isQueryFlag(isRevisitLead, 1) && !isQueryFlag(isPopup, 0) && !userState.loginStatus.value) {
        const res = await http.get(`/register/alert-user-login`, { data: obj } )
        if (res.data.user) {
            userState.user.value = res.data.user
        }
    }
}