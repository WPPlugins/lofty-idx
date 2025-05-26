import {isMobile, objectToQuery} from "@/util/index.js";
import { getQueryParams } from "@/util/index.js";
import http from "@/api";

const store = {}
function createStore(module) {
    const data = module.getModuleData()
    const state = {
        module,
        isShortCode: data.isShortCode,
        config: ref(data.isShortCode ? data.shortcode_config: {}),
        featureListingName: computed(()=> state.config.value.featureListingName),
        hideDropDown: ref(false),
        submitJs: data.submitJs,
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
        },
        async getReportByTitle(title) { // 原始title
            methods.syncUrl(title);
            const { data } = await http.post(`/admin/report/getByTitle`, {
                data: {
                    title
                }
            });
            state.config.value = {
                encryptId: data.encryptId,
                title: data.title,
                featureListingName: data.filterName,
                show_new: data.extraInfo.displayNewListing,
                show_pending: data.extraInfo.displayPendingListings,
                show_sold: data.extraInfo.displaySoldListings,
                leadSubscribeStatus: !!data.leadSubscribeStatus
            }
        },
        syncUrl(title) {
            let pathname = window.location.pathname;
            let obj =  getQueryParams();
            obj.report = encodeURIComponent(title)
            pathname = pathname + "?" + objectToQuery(obj);
            window.history.pushState(null, "", pathname);
        }
    }
    const obj = getQueryParams();
    if(obj.report) {
        methods.getReportByTitle(decodeURIComponent(obj.report))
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