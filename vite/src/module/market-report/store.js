import { isMobile } from "@/util/index.js";

const store = {}
function createStore(module) {
    const data = module.getModuleData()
    const state = {
        module,
        featureListingName: data.feature_listing_name
    }
    const methods = {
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