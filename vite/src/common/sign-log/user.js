import http from '@/api';
import getDefaultRule from "@/admin/leadCaptureSetting/triggerRule/defaultRule.js";
export const userState = {
  user: {},
  agent: {},
  loginStatus: false,
  permission: false,
  commonData: {},
  getUser() {
    return userState.user
  },
  async getCommonInfo() {
    const res = await http.get('/save-data/common-info');
    userState.user = res.data.leadUser || {};
    userState.agent = res.data.agentUser;
    userState.commonData = res.data.commonData || {};
    if(!userState.commonData.triggerRule) {
      userState.commonData.triggerRule = getDefaultRule()
    }
  },
  async initState(cb) {
    await userState.getCommonInfo();
    http.get('/checkLogin').then(res => {
      this.loginStatus = res.data.is_logged_in
      typeof cb === 'function' && cb(!!this.loginStatus)
    })
  }
};
