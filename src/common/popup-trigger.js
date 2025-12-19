import { userState } from "@/common/sign-log/user.js";
import { showSignIn } from "@/common/sign-log/index.js";
import { setStorage, getStorage } from '@/util';
import { getQueryParams } from '@/util';
const DETAIL_COUNT_KEY = 'lofty-trigger-detail-count';
const PAGE_COUNT_KEY = 'lofty-trigger-page-count';

/**
 * 触发登录注册的弹窗逻辑
 **/
function listingTrigger() {
    if(userState.loginStatus.value) {
        return
    }
    const triggerRule = userState.commonData.triggerRule;
    const obj = getQueryParams();
    const pageKey = obj.pageKey
    const { place, count, time, selectPages, type } = triggerRule
    if (place === 'page') {
        const A = selectPages.includes("search") && pageKey === 'search'
        const B = selectPages.includes("sold_listing") && pageKey === 'sold_listing'
        const show = A || B;
        if (!show) {
            return;
        }
        if (type === 'time') {
            setTimeout(showSignIn, time * 1000)
        } else {
            const num = (getStorage(PAGE_COUNT_KEY) || 0) + 1
            if(num >= count) {
                showSignIn(()=>{
                    setStorage(PAGE_COUNT_KEY, 0)
                })
            } else {
                setStorage(PAGE_COUNT_KEY, num)
            }
        }
    }
}
function listDetailTrigger() {
    if (userState.loginStatus.value) {
        return
    }
    const triggerRule = userState.commonData.triggerRule;
    const { place, count, time, type, selectPages } = triggerRule
    // 如果 TRIGGER REGISTRATION ON 是 Listing Detail Pages
    if (place === 'detail') {
        if (type === 'time') {
            setTimeout(showSignIn, time * 1000)
        } else {
            const num = (getStorage(DETAIL_COUNT_KEY) || 0) + 1
            if (num >= count) {
                showSignIn(()=>{
                    setStorage(DETAIL_COUNT_KEY, 0)
                })
            } else {
                setStorage(DETAIL_COUNT_KEY, num)
            }
        }
    }
    // 如果 TRIGGER REGISTRATION ON 是 Selected Pages
    if (place === 'page') {
        const name = window.location.href.split('/')[3]
        const A = selectPages.includes("listing_detail") && name === 'listing-detail'
        const B = selectPages.includes("sold_listing_detail") && name === 'sold-listing'
        const show = A || B
        if (!show) {
            return;
        }
        if (type === 'time') {
            setTimeout(showSignIn, time * 1000)
        } else {
            const num = (getStorage(DETAIL_COUNT_KEY) || 0) + 1;
            if (num >= count) {
                showSignIn(()=>{
                    setStorage(DETAIL_COUNT_KEY, 0)
                })
            } else {
                setStorage(DETAIL_COUNT_KEY, num)
            }
        }
    }
}
function featureListingTrigger() {
    if (userState.loginStatus.value || document.querySelector('.lofty-is-shortcode')) {
        return
    }
    const triggerRule = userState.commonData.triggerRule;
    const { place, count, time, selectPages, type } = triggerRule
    if (place === 'page' && selectPages.includes("featured_listing")) {
        if (type === 'count') {
            const num = (getStorage(PAGE_COUNT_KEY) || 0) + 1
            if (num >= count) {
                showSignIn(()=>{setStorage(PAGE_COUNT_KEY, 0)})
            } else {
                setStorage(PAGE_COUNT_KEY, num)
            }
        } else {
            setTimeout(showSignIn, time * 1000)
        }
    }
}

export  {
    listingTrigger,
    listDetailTrigger,
    featureListingTrigger
}