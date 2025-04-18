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
            const options = {
                action: 'lofty_idx_api',
                data: {
                    pageSize: data.layoutConfig.default,
                    page: 1,
                    listingType: 'featured-listing',
                    featureListingName : data.featureListingName || 'WP_CUSTOM_FEATURED_LISTING'
                },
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
            a.href = `/listing/?featureListingName=${data.featureListingName}&pageKey=search`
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