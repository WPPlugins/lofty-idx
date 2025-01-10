import { setStorage, getStorage } from "@/util";
import http from '@/api'
export const userState = {
  loginStatus: false,
  userId: 0,
  setUser(user) {
    if (!user) {
      localStorage.removeItem("user");
    } else {
      this.setLoginStatus(true);
      setStorage("user", user, 1000 * 60 * 60 * 24 * 30);
    }
  },
  getUser() {
    const user = getStorage("user");
    if (this.loginStatus && user) {
      return user;
    }
  },
  setLoginStatus(flag) {
    this.loginStatus = flag;
  },
  getLoginStatus() {
    return this.loginStatus;
  },
  checkLogin() {
    http.get('/checkLogin').then(res => {
      this.loginStatus = res.data.is_logged_in
      if(this.loginStatus) {
        this.userId = res.data.lead_id
      }
    })
  }
};
