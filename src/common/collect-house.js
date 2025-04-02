import http from '@/api'
import checkLogin from "@/common/sign-log/index.js";
import util from "@/util/index.js";

/**
 * 房源收藏的逻辑
 **/
export default function (listingId, collectStatus, callback) {
    checkLogin(async ()=>{
        const data = {
            listingId,
            status: !!collectStatus ? 2 : 1
        }
        const res = await http.get('/listing/listingCollect', { data })
        if(res.status.code === 0 && callback) {
            util.toast(!collectStatus ? 'Save Succeed and Add it to your Save Listings':'Cancel Succeed and Remove it to your Save Listings', 3000)
            callback(res.data)
        }
    })
}