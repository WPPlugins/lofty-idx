import http from '@/api';
import showMlsPop from "@/common/popup-mls.js";
import { userState } from "@/common/sign-log/user.js";
import { getHouseProtected } from "@/common/format/house-format.js";
import ProtectPop from "./components/protectPop.vue";
import { getQueryParams } from "@/util/index.js";
const store = {};
function createStore(module) {
    const moduleData = module.getModuleData()
    const state = {
        module,
        listingId: moduleData.listingId,
        sold: moduleData.sold,
        collectStatus: ref(false),
        previewPictures: reactive(moduleData.previewPictures),
        info: ref({}),
        // detail-map
        location: reactive({
            lat: 0,
            lng: 0,
            type: 'location'
        }),
        schoolGroups: ref([]),
        schoolMarkers: computed(()=>{
            const res = []
            state.schoolGroups.value.forEach(group => {
                group.data.forEach(item => {
                    res.push({
                        id: item.id,
                        hjId: item.hjId,
                        key: `${item.latitude}-${item.longitude}`,
                        lat: +item.latitude,
                        lng: +item.longitude,
                        name: item.name,
                        icon: 'lofty-icon-school2',
                        group: group.label
                    })
                })
            })
            return res
        }),
        // request-tour
        tourType: ref('tour_info'),
        dayList: reactive([]),
        dayIndex: ref(0),
    }
    const methods = {
        async getDetailInfo() {
            if(!state.listingId) {
                window.location.reload()
                return
            }
            const options = {
                data: {
                    listingId: state.listingId,
                    isSold: state.sold
                },
                headers: {
                    trackingpagekey: state.sold ? 'sold_listing_detail' : 'listing_detail'
                }
            }
            const { data } = await http.get('/listing/detail', options)
            state.collectStatus.value = data.collectStatus
            state.info.value = data.info
            state.location.name = data.info.streetAddress
            state.location.key = `house-${data.info.longitude}-${data.info.latitude}`
            state.location.lng = data.info.longitude
            state.location.lat = data.info.latitude
            const mls = userState.mlsList.find?.(t => t.id === data.info.mlsOrg.id)
            if (mls) {
                showMlsPop(mls)
            }
            const obj = getQueryParams();
            const { isPopup } = obj
            if(getHouseProtected(data.info) && isPopup !== '0') {
                const div = document.createElement('div')
                document.body.appendChild(div)
                createApp(ProtectPop, { isDetailPage: true}).mount(div)
            }
        },
        async getNearBySchool() {
            const params = {
                page: 1,
                pageSize: 10,
                status: state.sold ? 'sold' : 'active',
                miles: 5
            }
            const { data } = await http.get(`/search/listing/detailNearBy/${state.listingId}`, {data: params})
            if(data && data.length > 0) {
                const school = data.find(item => item.type === 'school')
                if(school?.groups){
                    state.schoolGroups.value = school.groups
                }
            }
        },
        getDayList() {
            const now = Date.now();
            const OneDay = 24 * 60 * 60 * 1000;
            for(let i = 0;i < 30; i++) {
                const date = new Date(now + i * OneDay)
                date.setHours(0, 0, 0, 0)
                const day = date.getDate();
                state.dayList.push({
                    month: date.toLocaleString("en-US", { month: "short" }),
                    week: date.toLocaleString('en-US', { weekday: 'short' }),
                    dayNum: day,
                    date
                })
            }
        }
    }
    methods.getDayList()
    methods.getNearBySchool()
    return {
        ...state,
        ...methods,
        onLoad:  methods.getDetailInfo()
    }
}
export function initStore(module) {
    store[module.id] = createStore(module)
}

export default store