import http from '@/api';
import showMlsPop from '@/common/popup-mls.js';
import { userState } from '@/common/sign-log/user.js';
import { getHouseProtected } from '@/common/format/house-format.js';
import ProtectPop from './components/protectPop.vue';
import PopMgr from '@/components/pop/popMgr.js';
import { getQueryParams, isQueryFlag, safeReload } from '@/util/index.js';
import {
    SPECIFIC_MLS_ID,
    getOfficeStatus,
    getTemplate,
    getMlsStatus,
    isAttributionNextToCta,
} from '@/common/mls-compliance.js';

const store = {};
function createStore(module) {
    const moduleData = module.getModuleData();
    const state = {
        module,
        listingId: moduleData.listingId,
        sold: moduleData.sold,
        collectStatus: ref(false),
        previewPictures: reactive(moduleData.previewPictures),
        info: ref({}),
        // WT-757: listing broker attribution html rendered next to CTA buttons (NWMLS Rule 22).
        // Reuses the server-rendered .lofty-mls-info html so phone formatting / template
        // resolution stay identical to the copy under the hero; empty for non-whitelisted MLS.
        ctaAttribution: ref(''),
        // detail-map
        location: reactive({
            lat: 0,
            lng: 0,
            type: 'location',
        }),
        schoolGroups: ref([]),
        schoolMarkers: computed(() => {
            const res = [];
            state.schoolGroups.value.forEach((group) => {
                group.data.forEach((item) => {
                    res.push({
                        id: item.id,
                        hjId: item.hjId,
                        key: `${item.latitude}-${item.longitude}`,
                        lat: +item.latitude,
                        lng: +item.longitude,
                        name: item.name,
                        icon: 'lofty-icon-school2',
                        group: group.label,
                    });
                });
            });
            return res;
        }),
        // request-tour
        tourType: ref('tour_info'),
        dayList: reactive([]),
        dayIndex: ref(0),
    };
    const methods = {
        async getDetailInfo() {
            if (!state.listingId) {
                if (safeReload()) {
                    console.error('listingId is not found', moduleData);
                    return;
                }
                return;
            }
            const options = {
                data: {
                    listingId: state.listingId,
                    isSold: state.sold,
                    // WT-1084: same as the server-rendered request (LoftyIDXListingDetailPage::fetchDetail),
                    // so the backend links the lead's view to this page without relying on the Referer.
                    uri: window.location.pathname + window.location.search,
                },
                headers: {
                    trackingpagekey: state.sold
                        ? 'sold_listing_detail'
                        : 'listing_detail',
                },
            };
            const { data } = await http.get('/listing/detail', options);
            state.collectStatus.value = data.collectStatus;
            state.info.value = data.info;
            state.location.name = data.info.streetAddress;
            state.location.key = `house-${data.info.longitude}-${data.info.latitude}`;
            state.location.lng = data.info.longitude;
            state.location.lat = data.info.latitude;
            // 当前 listing detail 信息写到 window 全局，login-form 注册时读 listingId + sold
            // 作为 RegisterParam，homethy SiteRegisterService.listingInfoHandler 反查 listing
            // 详情自动填 CRM lead 的 Property Address，跟 site-cms 主链路一致（AM-584538）。
            window.__loftyCurrentListing__ = {
                listingId: data.info.id,
                sold: state.sold,
            };

            if (data.info?.mlsOrg?.id) getMlsStatus(data.info.mlsOrg.id);

            const mls = userState.mlsList.find?.(
                (t) => t.id === data.info.mlsOrg.id
            );

            const brokerageInfoElement =
                document.querySelector('.lofty-mls-info');
            const copyrightElement =
                document.querySelector('.lofty-mls-copyright');
            if (mls) {
                showMlsPop(mls);
            }
            if (
                data.info?.mlsOrg?.id &&
                SPECIFIC_MLS_ID.includes(data.info.mlsOrg.id)
            ) {
                const res = await getOfficeStatus(
                    [state.listingId],
                    state.sold
                );
                if (res && Object.keys(res).length) {
                    const officeStatus = res[state.listingId] || false;

                    if (!officeStatus) {
                        state.info.value = {
                            ...state.info.value,
                            mlsOrg: {
                                ...state.info.value?.mlsOrg,
                                template: getTemplate(
                                    state.info.value,
                                    officeStatus,
                                    'template'
                                ),
                            },
                        };

                        if (brokerageInfoElement) {
                            brokerageInfoElement.innerHTML =
                                state.info.value.mlsOrg.template;
                        }
                    }
                }
            }
            if (brokerageInfoElement) {
                brokerageInfoElement.style.display = 'block';
            }
            state.ctaAttribution.value =
                isAttributionNextToCta(state.info.value) && brokerageInfoElement
                    ? brokerageInfoElement.innerHTML.trim()
                    : '';
            if (copyrightElement) {
                let copyright = data.info?.mlsOrg?.copyright || ''
                copyright = copyright.replace(
                    "${.now?string('yyyy')}",
                    new Date().getFullYear()
                );
                // copyrightElement.innerHTML = copyright;
                copyrightElement.style.display = 'block';
            }

            const obj = getQueryParams();
            const { isPopup } = obj;
            if (getHouseProtected(data.info) && !isQueryFlag(isPopup, 0)) {
                let ins;
                ins = PopMgr.create(ProtectPop, {
                    isDetailPage: true,
                    onClose: () => ins?.unMountSelf(),
                });
            }
        },
        async getNearBySchool() {
            const params = {
                page: 1,
                pageSize: 10,
                status: state.sold ? 'sold' : 'active',
                miles: 5,
            };
            // detailNearBy 会连带返回最多 200 条附近房源，这里一条都用不到；
            // detailNearBySchool 直接返回学校分组（groups）。
            const { data } = await http.get(
                `/search/listing/detailNearBySchool/${state.listingId}`,
                { data: params }
            );
            if (Array.isArray(data) && data.length > 0) {
                state.schoolGroups.value = data;
            }
        },
        getDayList() {
            const now = Date.now();
            const OneDay = 24 * 60 * 60 * 1000;
            for (let i = 0; i < 30; i++) {
                const date = new Date(now + i * OneDay);
                date.setHours(0, 0, 0, 0);
                const day = date.getDate();
                state.dayList.push({
                    month: date.toLocaleString('en-US', { month: 'short' }),
                    week: date.toLocaleString('en-US', { weekday: 'short' }),
                    dayNum: day,
                    date,
                });
            }
        },
    };
    methods.getDayList();
    methods.getNearBySchool();
    return {
        ...state,
        ...methods,
        onLoad: methods.getDetailInfo(),
    };
}
export function initStore(module) {
    store[module.id] = createStore(module);
}

export default store;
