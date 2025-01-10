import { isMobile } from "@/util/index.js";

const store = {}
function createStore(module) {
    const data = module.getModuleData()
    const state = {
        module,
        featureListingName: data.feature_listing_name
    }
    const methods = {
        moreClick() {
            const a = document.createElement('a')
            a.href = `/listing/?featureListingName=${state.featureListingName}`
            document.body.appendChild(a)
            a.click()
            document.body.removeChild(a)
        },
        getPageSize() {
            if(isMobile) {
                return 4
            } else {
                const width = window.innerWidth
                if(width > 1480) {
                    return 4
                } else if(width > 900) {
                    return 3
                }
            }
        }
    }
    return {
        ...state,
        ...methods,
    }
}
export function initStore(module) {
    store[module.id] = createStore(module)
}

export default store