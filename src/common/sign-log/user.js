import http from '@/api';
import getDefaultRule from "@/admin/leadCaptureSetting/triggerRule/defaultRule.js";
export const userState = {
  user: ref({}),
  agent: {},
  loginStatus: computed(()=> !!userState.user.value.id),
  vowStatus: computed(()=> !!userState.user.value.vowListingStatus),
  permission: false,
  commonData: {},
  mlsList: [],
  getUser() {
    return userState.user.value
  },
  async getCommonInfo() {
    const res = await http.get('/common-info');
    userState.user.value = res.data.leadUser || {};
    userState.agent = res.data.agentUser;
    userState.commonData = res.data.commonData || {};
    if(!userState.commonData.triggerRule) {
      userState.commonData.triggerRule = getDefaultRule()
    }
  },
  // Set by pages that log the visitor in from the URL (see auto-login.js).
  // common-info must be sent after it settles: the login response sets the lead
  // cookie, and common-info overwrites user with whatever that cookie resolves to.
  loginReady: null,
  async initState(cb) {
    await Promise.all([userState.getMlsInfo(), userState.loginReady]);
    await userState.getCommonInfo();
    typeof cb === 'function' && cb(!!this.loginStatus.value)
  },
  async getMlsInfo() {
    const res = await http.get('/listing/mls-info');
    userState.mlsList = res.data
  }
};
