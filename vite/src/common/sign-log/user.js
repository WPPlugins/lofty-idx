import http from '@/api'
export const userState = {
  user: {},
  agent: null,
  loginStatus: false,
  userId: 0,
  permission: false,
  commonData: {},
  setUser(user) {
    userState.user = user
  },
  getUser() {
    return userState.user
  },
  async getAgent() {
    if(!userState.agent) {
      await userState.getCommonInfo()
    }
    return userState.agent
  },
  setLoginStatus(flag) {
    this.loginStatus = flag;
  },
  getLoginStatus() {
    return this.loginStatus;
  },
  async getCommonInfo() {
    const res = await http.get('/save-data/common-info');
    userState.user = res.data.leadUser || {};
    userState.agent = res.data.agentUser;
    userState.commonData = res.data.commonData || {};
  },
  checkLogin(cb) {
    userState.getCommonInfo()
    http.get('/checkLogin').then(res => {
      this.loginStatus = res.data.is_logged_in
      if(this.loginStatus) {
        this.userId = res.data.lead_id
      }
      typeof cb === 'function' && cb(!!this.loginStatus)
    })
  }
};
