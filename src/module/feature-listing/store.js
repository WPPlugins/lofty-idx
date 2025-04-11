import http from '@/api'
import formatHouse from "@/common/format/house-format.js";
import { isMobile } from "@/util/index.js";

const store = {}
function createStore(module) {
    const data = module.getModuleData();
    const state = {
        module,
        data,
        layout: data.layout || 'grid',
        featuredListingName: data.featuredListingName,
        list: ref([]),
        showMore: ref(data.layoutConfig.showButton),
        moreText: ref(data.layoutConfig.buttonText),
        isShortCode: !!data.shortcode_config.layout,
        shortcode_config: data.shortcode_config,
    }
    const methods = {
        async searchList() {
            const params = {
                pageSize: data.layoutConfig.default,
                page: 1
            }
            if (state.isShortCode && state.shortcode_config.condition) {
                params.condition = JSON.stringify(state.shortcode_config.condition)
            } else  {
                params.listingType = 'featured-listing'
                params.featureListingName = data.featureListingName || 'WP_CUSTOM_FEATURED_LISTING'
            }
            const options = {
                action: 'lofty_idx_api',
                data: params,
                headers: {}
            }
            if (!state.isShortCode) {
                options.headers.trackingpagekey = 'featured_listing'
            }
            const res = await http.get('/search/realTimeListings', options);
            res.data.listings.forEach(item => formatHouse(item))
            state.list.value = res.data.listings
        },
        moreClick() {
            const a = document.createElement('a')
            a.target = isMobile ? '_self' : '_blank';
            if (state.isShortCode) {
                a.href = `/listing/?pageKey=search&condition=${encodeURIComponent(JSON.stringify(state.shortcode_config.condition || {}))}`
            } else {
                a.href = `/listing/?featureListingName=${data.featureListingName}&pageKey=search`
            }
            document.body.appendChild(a)
            a.click()
            document.body.removeChild(a)
        },
    }
    return {
        ...state,
        ...methods,
        onload: methods.searchList()
    }
}
export function initStore(module) {
    store[module.id] = createStore(module)
}

export default store