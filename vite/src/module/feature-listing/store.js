import http from '@/api'
import formatHouse from "@/common/format/house-format.js";

const store = {}
function createStore(module) {
    const data = module.getModuleData()
    const state = {
        module,
        data,
        layout: data.layout || 'grid',
        featuredListingName: data.featuredListingName,
        list: ref([]),
        showMore: ref(data.layoutConfig.showButton),
        moreText: ref(data.layoutConfig.buttonText),
    }
    const methods = {
        async searchList() {
            const params = {
                pageSize: data.layoutConfig.default,
                page: 1,
                listingType: 'featured-listing',
                featureListingName: data.featureListingName || 'WP_CUSTOM_FEATURED_LISTING'
            }
            const res = await http.get('/search/realTimeListings', { data: params })
            res.listings.forEach(item => formatHouse(item))
            state.list.value = res.listings
        },
        moreClick() {
            const a = document.createElement('a')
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