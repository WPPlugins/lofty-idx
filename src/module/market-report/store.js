import { isMobile } from "@/util/index.js";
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
        async getReportById(id) {
            const { data } = await http.get(`/admin/report/getReport/${id}`);
            state.config.value = {
                encryptId: id,
                title: data.title,
                featureListingName: data.filterName,
                show_new: data.extraInfo.displayNewListing,
                show_pending: data.extraInfo.displayPendingListings,
                show_sold: data.extraInfo.displaySoldListings,
                leadSubscribeStatus: !!data.leadSubscribeStatus
            }
        }
    }
    const obj = getQueryParams();
    if(obj.reportId) {
        methods.getReportById(obj.reportId)
    }
    state.hideDropDown.value = state.isShortCode || !!obj.reportId
    return {
        ...state,
        ...methods,
    }
}
export function initStore(module) {
    store[module.id] = createStore(module)
}

export default store