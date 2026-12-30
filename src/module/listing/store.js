import http from '@/api';
import axios from 'axios';
import util, { debounce, getQueryParams, isQueryFlag, objectToQuery } from '@/util';
import { isValidValue } from '@/components/search-bar/util.js';
import { showLoading } from '@/common/loading.js';
import mapUtil from '@/components/map-here/js/mapUtil.js';
import Latlng from '@/components/map-here/js/latlng.js';
import formatHouse, {
    getHouseProtected,
} from '@/common/format/house-format.js';
import collectHouse from '@/common/collect-house.js';
import verifyEmail from '@/common/verify-email.js';
import { showSignIn } from '@/common/sign-log/index.js';
import {
    SPECIFIC_MLS_ID,
    getOfficeStatus,
    getTemplate,
} from '@/common/mls-compliance.js';

const timezone = util.getTimeZone();
const store = {};
function createStore(module) {
    const state = {
        cancelList: null,
        cancelMap: null,
        module,
        hasMap: ref(true),
        showMap: ref(!util.isMobile),
        featureListingName: ref(''),
        listingType: computed(() => {
            if (state.featureListingName.value && !state.sold.value) {
                return 'featured-listing';
            } else if (state.sold.value) {
                return 'sold-listing';
            }
            return '';
        }),
        // list variable
        counts: ref(0),
        totalPage: ref(0),
        searchType: ref('All'),
        listings: ref([]),
        mlsList: reactive([]),
        listingSort: ref('RELEVANCE'),
        currPage: ref(1),
        pageSize: ref(12),
        address: ref(''),
        condition: reactive({}),
        uiConfig: reactive({}),
        sold: ref(false),
        // map variable
        map: ref(null),
        zoom: ref(14),
        mapSyncList: ref(false),
        rect: null,
        mapSyncType: ref(''), // mapArea, polygon, radius
        mapPath: ref(''),
        needMapPath: computed(() => {
            return ['mapArea', 'polygon'].includes(state.mapSyncType.value);
        }),
        mapRadius: ref([]),
        polygonPath: ref([]),
        markerData: reactive({
            aggregation: [],
            house: [],
            school: [],
            activeHouse: null,
            activeHouseKey: 1,
        }),
        showSchool: ref(false),
        schoolData: {},
        drawing: ref(false),
        geometry: ref([]),
        // other scene config
        shortCodeConfig: ref({}),
        isShortCode: computed(() => !!state.shortCodeConfig.value.layout),
    };
    const methods = {
        searchList: debounce(async function () {
            try {
                if (state.cancelList) {
                    state.cancelList.cancel(
                        'search-list canceled due to new request.'
                    );
                }
                state.cancelList = axios.CancelToken.source();
                const data = {
                    condition: JSON.stringify(helper.formatCondition()),
                    pageSize: state.pageSize.value,
                    page: state.currPage.value,
                    currPage: state.currPage.value,
                    listingSort: state.listingSort.value,
                    listingType: state.listingType.value,
                    featureListingName: state.featureListingName.value,
                    timeline: true,
                    mls_list_id: JSON.stringify(state.mlsList),
                    uiConfig: JSON.stringify(state.uiConfig),
                    timezone,
                };
              
                if (state.mapSyncList.value) {
                    let newCondition = helper.formatCondition();
                    if (state.mapSyncType.value === 'radius') {
                        newCondition.location = {
                            mapRadius: state.mapRadius.value,
                        };
                    } else if (state.needMapPath.value) {
                        newCondition.location = {
                            mapPath: state.mapPath.value,
                        };
                        if (!state.mapPath.value) {
                            return;
                        }
                    }
                    data.condition = JSON.stringify(newCondition);
                }
                const options = {
                    action: 'lofty_idx_api',
                    data,
                    cancelToken: state.cancelList.token,
                };
                const list = state.module.$('.lofty-listing');
                const hideLoading = showLoading(list);
                list.classList.add('lofty-empty-listing');
                helper.asyncListConditionToUrl(data);
                const res = await http.get('/search/realTimeListings', options);
                hideLoading();
                // Send check-in data for the listings
                list.innerHTML = res.data.html;
                state.totalPage.value = res.data.totalPage;
                state.counts.value = res.data.counts;
                state.listings.value = res.data.listings;
                state.searchType.value = res.data.searchType;

                const listHouseTags = list.querySelectorAll('.lofty-house-tag');
                const listingIds = [];
                for (const house of res.data.listings) {
                    if (SPECIFIC_MLS_ID.includes(house.mlsOrgId))
                        listingIds.push(house.id);
                }

                if (listingIds?.length) {
                    const res = await getOfficeStatus(
                        listingIds,
                        state.listingType.value === 'sold-listing'
                    );

                    if (res && Object.keys(res).length) {
                        state.listings.value.forEach((house, index) => {
                            const officeStatus = res[house.id] || false;
                            state.listings.value[index] = {
                                ...house,
                                mlsOrg: {
                                    ...house.mlsOrg,
                                    cardTemplate: getTemplate(
                                        house,
                                        officeStatus,
                                        'cardTemplate'
                                    ),
                                },
                            };
                            // only specific MLS need the rewritten text, others keep the server-rendered one
                            if (
                                listHouseTags[index] &&
                                listingIds.includes(house.id)
                            )
                                listHouseTags[index].innerHTML =
                                    state.listings.value[
                                        index
                                    ].mlsOrg.cardTemplate;
                        });
                    }
                }

                listHouseTags.forEach((tag) => {
                    tag.style.display = 'block';
                });

                list.classList.remove('lofty-empty-listing');
                methods.addCardEvents();
            } catch (e) {}
        }, 300),
        searchMap: debounce(async function () {
            if (
                !state.showMap.value ||
                !state.map.value ||
                !Number.isInteger(state.zoom.value)
            ) {
                return;
            }
            try {
                if (state.cancelMap) {
                    state.cancelMap.cancel(
                        'search-map canceled due to new request.'
                    );
                }
                state.cancelMap = axios.CancelToken.source();
                if (state.mapSyncList.value && state.needMapPath.value) {
                    await methods.getMapPath();
                    state.currPage.value = 1;
                    methods.searchList();
                }
                const data = {
                    mobile: util.isMobile,
                    mapSearch: true,
                    layoutType: 'map',
                    listingSort: state.listingSort.value,
                    listingType: state.listingType.value,
                    featureListingName: state.featureListingName.value,
                    zoom: state.zoom.value,
                    rect: helper.getRect(),
                    condition: JSON.stringify(helper.formatCondition()),
                    timezone,
                };
                
                helper.formatLocation(data);
                const options = {
                    action: 'lofty_idx_api',
                    data: data,
                    cancelToken: state.cancelMap.token,
                };
                methods.searchSchool(state.schoolData);
                helper.asyncMapConditionToUrl();
                const res = await http.get('/search/realTimeListings', options);
                state.markerData.aggregation = helper.dealAggregationData(
                    res.data.aggregation || []
                );
                state.markerData.house = helper.dealHouseData(
                    res.data.house || []
                );
                state.markerData.activeHouse = null;
                state.markerData.activeHouseKey = Date.now();
            } catch (e) {}
        }, 300),
        searchSchool: debounce(async function (schoolData) {
            if (state.showSchool.value) {
                state.schoolData = schoolData;
                const data = {
                    ...schoolData,
                    condition: JSON.stringify(helper.formatCondition()),
                    zoom: state.zoom.value,
                    rect: helper.getRect(),
                    mapSearch: false,
                    t: Date.now(),
                };
                if (state.mapSyncList.value) {
                    let newCondition = helper.formatCondition();
                    newCondition.location = {};
                    data.condition = JSON.stringify(newCondition);
                    helper.formatLocation(data);
                }
                state.markerData.school = [];
                const res = await http.get('/search/schools', { data });
                if (res && res.data) {
                    state.markerData.school = res.data.map((item) => {
                        item.key = `school-${item.latitude}${
                            item.longitude
                        }${Date.now()}`;
                        item.lat = +item.latitude;
                        item.lng = +item.longitude;
                        return item;
                    });
                }
            }
        }, 300),
        async getMapPath() {
            const options = {
                data: {
                    mapPointList: mapUtil.getFormatBounds(state.map.value),
                },
            };
            if (state.mapSyncType.value === 'polygon') {
                options.data.mapPointList = state.polygonPath.value;
            }
            const res = await http.post('/search/mapPath', options);
            state.mapPath.value = res.data.regionId;
        },
        async restorePolygonFromMapPath() {
            if (state.mapSyncType.value !== 'polygon') return;
            if (state.mapPath.value && !state.polygonPath.value.length) {
                // Hash case: regionId is set but coords are missing — fetch coords for map rendering
                const regionId = state.mapPath.value;
                try {
                    const res = await http.get('/search/mapPath', { data: { regionId } });
                    const pointList = res.data?.pointList;
                    if (pointList?.length) {
                        state.polygonPath.value = pointList;
                    }
                } catch (e) {
                    console.warn('[polygon restore from hash] failed:', regionId, e);
                }
            } else if (!state.mapPath.value && state.polygonPath.value.length) {
                // Array case: coords are already set but hash is missing — generate hash then search
                try {
                    await methods.getMapPath();
                    methods.searchList();
                } catch (e) {
                    console.warn('[polygon restore from points] failed:', e);
                }
            }
        },
        removeMapTag() {
            state.mapSyncList.value = false;
            state.mapSyncType.value = '';
            state.mapPath.value = null;
            state.polygonPath.value = [];
            state.mapRadius.value = [];
        },
        addCardEvents() {
            const houseList = module.$all('.lofty-listing .lofty-house-item');
            Array.from(houseList).forEach((item) => {
                const heartIcon = item.querySelector('.collect-heart');
                if (heartIcon) {
                    heartIcon.onclick = () => {
                        const houseId = item.getAttribute('house-id');
                        const isCollected = heartIcon.classList.contains(
                            'lofty-icon-heart-fill'
                        );
                        collectHouse(houseId, isCollected, () => {
                            if (isCollected) {
                                heartIcon.classList.remove(
                                    'lofty-icon-heart-fill'
                                );
                                heartIcon.classList.add('lofty-icon-heart');
                            } else {
                                heartIcon.classList.remove('lofty-icon-heart');
                                heartIcon.classList.add(
                                    'lofty-icon-heart-fill'
                                );
                            }
                        });
                    };
                }
                const loginBox = item.querySelector('.lofty-house-login-box');
                if (loginBox) {
                    if (loginBox.querySelector('.lofty-register')) {
                        loginBox.querySelector('.lofty-register').onclick =
                            () => {
                                showSignIn(
                                    () => {
                                        window.location.reload();
                                    },
                                    '',
                                    'register'
                                );
                            };
                    }
                    if (loginBox.querySelector('.lofty-login')) {
                        loginBox.querySelector('.lofty-login').onclick = () => {
                            showSignIn(
                                () => {
                                    window.location.reload();
                                },
                                '',
                                'login'
                            );
                        };
                    }
                    if (loginBox.querySelector('.lofty-verify')) {
                        loginBox.querySelector('.lofty-verify').onclick =
                            () => {
                                verifyEmail();
                            };
                    }
                }
            });
        },
    };
    const helper = {
        formatCondition() {
            let condition = {};
            for (let key in state.condition) {
                let value = state.condition[key];
                if (
                    state.uiConfig[key] &&
                    state.uiConfig[key].sqft === 'acre'
                ) {
                    value = value
                        .split(',')
                        .map((e) => (+e ? +e * 43560 : ''))
                        .toString();
                }
                if (isValidValue(value)) {
                    condition[key] = value;
                }
            }
            state.address.value = '';
            if (condition.location && state.mapSyncList.value === false) {
                const allAddress = Object.values(condition.location).reduce(
                    (res, cur) => res.concat(cur),
                    []
                );
                if (allAddress.length === 1) {
                    state.address.value = allAddress[0].split(',')[0];
                }
            }
            return condition;
        },
        formatLocation(data) {
            if (state.mapSyncType.value === 'polygon') {
                let newCondition = helper.formatCondition();
                newCondition.location = { mapPath: state.mapPath.value };
                data.condition = JSON.stringify(newCondition);
            } else if (state.mapSyncType.value === 'radius') {
                let newCondition = helper.formatCondition();
                newCondition.location = { mapRadius: state.mapRadius.value };
                data.condition = JSON.stringify(newCondition);
            }
        },
        asyncListConditionToUrl(data) {
            if (state.isShortCode.value) {
                return;
            }
            let pathname = window.location.pathname;
            let obj = getQueryParams();
            Object.entries(data).forEach(([key, value]) => {
                let val = value;
                if (typeof value === 'object') {
                    val = JSON.stringify(value);
                }
                if (key === 'uiConfig' || key === 'condition') {
                    val = encodeURIComponent(val);
                }
                if (
                    !!val &&
                    [
                        'currPage',
                        'pageSize',
                        'listingSort',
                        'listingType',
                        'uiConfig',
                        'condition',
                        'featureListingName',
                    ].includes(key)
                ) {
                    obj[key] = val;
                }
                obj.address = encodeURIComponent(state.address.value);
                if (!document.querySelector('.lofty-is-shortcode')) {
                    obj.pageKey = state.sold.value ? 'sold_listing' : 'search';
                }
            });
            obj.hideMap = state.showMap.value ? 0 : 1;
            pathname = pathname + '?' + objectToQuery(obj);
            window.history.pushState(null, '', pathname);
        },
        asyncMapConditionToUrl() {
            if (state.isShortCode.value) {
                return;
            }
            let pathname = window.location.pathname;
            let obj = getQueryParams();
            // obj是一个对象，值都是字符串
            delete obj.rect;
            delete obj.polygonPath;
            delete obj.mapRadius;
            obj.zoom = state.zoom.value;
            if (obj.condition) {
                obj.condition = encodeURIComponent(obj.condition);
            }
            if (obj.uiConfig) {
                obj.uiConfig = encodeURIComponent(obj.uiConfig);
            }
            if (state.mapSyncList.value) {
                if (state.mapSyncType.value === 'mapArea') {
                    obj.rect = encodeURIComponent(helper.getRect());
                } else if (state.mapSyncType.value === 'polygon') {
                    if (!state.mapPath.value) {
                        // No hash yet — include raw coords so polygon can be restored on refresh
                        // (backward compat for old links that lack condition.location.mapPath)
                        obj.polygonPath = encodeURIComponent(
                            JSON.stringify(state.polygonPath.value)
                        );
                    }
                    // When hash is present in condition.location.mapPath, polygon can be
                    // restored via GET /search/mapPath; polygonPath is already deleted above.
                } else if (state.mapSyncType.value === 'radius') {
                    obj.mapRadius = encodeURIComponent(
                        JSON.stringify(state.mapRadius.value)
                    );
                }
            }
            pathname = pathname + '?' + objectToQuery(obj);
            window.history.pushState(null, '', pathname);
        },
        initConditionFromUrl() {
            const url = getQueryParams();
            if (url.currPage || url.condition) {
                let urlCondition = url.condition
                    ? JSON.parse(decodeURIComponent(url.condition))
                    : {};
                let urlConfig = url.uiConfig
                    ? JSON.parse(decodeURIComponent(url.uiConfig))
                    : {};
                if (urlCondition.location?.mapPath) {
                    const mapPath = urlCondition.location.mapPath;
                    if (typeof mapPath === 'string') {
                        // regionId hash from Property Alert email link (e.g. "1LWddc_8cgzC").
                        // Preserve it so searchList() filters by region immediately, then
                        // restorePolygonFromMapPath() async-fetches full coords for map rendering.
                        state.mapPath.value = mapPath;
                        state.mapSyncType.value = 'polygon';
                        state.mapSyncList.value = true;
                    } else if (Array.isArray(mapPath) && mapPath.length > 0) {
                        // Already an array of coordinate points (e.g. mapArea-type saved condition).
                        // Restore polygon directly without API call.
                        state.polygonPath.value = mapPath.map(item =>
                            typeof item === 'string' ? JSON.parse(item) : item
                        );
                        state.mapSyncType.value = 'polygon';
                        state.mapSyncList.value = true;
                    }
                    delete urlCondition.location.mapPath;
                }
                if(urlCondition.location?.mapRadius) {
                    if(!url.mapRadius){
                        url.mapRadius = JSON.stringify(urlCondition.location.mapRadius)
                    }
                    delete urlCondition.location.mapRadius
                }
                if (url.rect) {
                    state.rect = decodeURIComponent(url.rect);
                    state.mapSyncType.value = 'mapArea';
                    state.mapSyncList.value = true;
                } else if (url.polygonPath) {
                    state.polygonPath.value = JSON.parse(
                        decodeURIComponent(url.polygonPath)
                    );
                    state.mapSyncType.value = 'polygon';
                    state.mapSyncList.value = true;
                } else if (url.mapRadius) {
                    state.mapSyncType.value = 'radius';
                    state.mapRadius.value = JSON.parse(
                        decodeURIComponent(url.mapRadius)
                    );
                    state.mapSyncList.value = true;
                }
                Object.keys(urlCondition).forEach((key) => {
                    state.condition[key] = urlCondition[key];
                });
                Object.keys(urlConfig).forEach((key) => {
                    state.uiConfig[key] = urlConfig[key];
                });
                state.address.value = decodeURIComponent(url.address || '');
                state.listingSort.value = url.listingSort || 'RELEVANCE';
                state.currPage.value = +url.currPage || 1;
                state.pageSize.value = +url.pageSize || 12;
                state.zoom.value = +url.zoom || 14;
                if (url.hideMap !== undefined) {
                    state.showMap.value = !isQueryFlag(url.hideMap, 1);
                }
            }
        },
        dealAggregationData(list) {
            list.forEach((item) => {
                item.key = `key-${item.latitude}${item.longitude}${Date.now()}`;
                item.lat = +item.latitude;
                item.lng = +item.longitude;
                if (Array.isArray(item.bounds)) {
                    item.bounds = item.bounds.map((point) => {
                        return {
                            lat: point.latitude,
                            lng: point.longitude,
                        };
                    });
                }
            });
            return list;
        },
        dealHouseData(list) {
            list = list.filter((item) => !getHouseProtected(item));
            function getMinPrice(items) {
                return items.reduce((pre, cur) => {
                    if (pre === null) {
                        return cur;
                    }
                    let prePrice = pre.soldPrice || pre.price;
                    let curPrice = cur.soldPrice || cur.price;
                    return curPrice < prePrice ? cur : pre;
                }, null);
            }

            const listings = Latlng.generateDataByLatlng(list);
            listings.forEach((item) => {
                const min = getMinPrice(item.items);
                item.key = `key-${item.lat}${item.lng}${Date.now()}`;
                item.price = min.soldPrice || min.price;
                item.nodisclosureDes = min.nodisclosureDes;
                item.items.forEach((e) => formatHouse(e));
            });
            return listings;
        },
        getRect() {
            const box = state.map.value
                .getViewModel()
                .getLookAtData()
                .bounds.getBoundingBox();
            if (box) {
                return `${box.getTop()},${box.getLeft()},${box.getBottom()},${box.getRight()}`;
            }
        },
        toggleMap() {
            state.showMap.value = !state.showMap.value;
            state.currPage.value = 1;
            state.pageSize.value = state.showMap.value ? 12 : 24;
            helper.toggleClass();
            methods.searchList();
        },
        toggleClass() {
            if (!state.hasMap.value) {
                return;
            }
            if (state.showMap.value) {
                module.$('.lofty-result-listing').classList.add('has-map');
                module
                    .$('#lofty-map-container')
                    .classList.remove('lofty-hidden');
            } else {
                module.$('.lofty-result-listing').classList.remove('has-map');
                module.$('#lofty-map-container').classList.add('lofty-hidden');
            }
        },
    };
    const data = module.getModuleData();
    state.counts.value = data.counts || 0;
    state.mlsList = reactive(data.mls_list);
    state.searchType.value = data.searchType;
    state.totalPage.value = data.totalPage || 0;
    state.sold.value = data.sold;
    state.hasMap.value = data.hasMap;
    state.shortCodeConfig.value = data.shortcode_config || {};
    state.featureListingName.value = data.featureListingName || '';
    if (data.listingSort) {
        // shortcode 配置的 sort 作为页面初始排序;独立页面 data.listingSort 恒为空,
        // 仍由下方 initConditionFromUrl 按 URL 初始化(AM-605169)
        state.listingSort.value = data.listingSort;
    }
    if (!state.shortCodeConfig.value.layout) {
        // is-shortCode
        helper.initConditionFromUrl();
        methods.restorePolygonFromMapPath(); // fire-and-forget: restores polygon coords for map rendering
    }
    methods.searchList();
    return {
        ...state,
        ...methods,
        formatCondition: helper.formatCondition,
        formatLocation: helper.formatLocation,
        getRect: helper.getRect,
        toggleMap: helper.toggleMap,
        toggleClass: helper.toggleClass,
        dealHouseData: helper.dealHouseData,
    };
}
export function initStore(module) {
    store[module.id] = createStore(module);
}
export default store;
