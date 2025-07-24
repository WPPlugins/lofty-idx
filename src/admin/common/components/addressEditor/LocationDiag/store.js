import http from "@/api";
import util, { debounce } from '@/util';
import { isValidValue } from "@/components/search-bar/util.js";
import mapUtil from "@/components/map-here/js/mapUtil.js";
import Latlng from "@/components/map-here/js/latlng.js";
import formatHouse, { getHouseProtected } from "@/common/format/house-format.js";



const timezone = util.getTimeZone()
function createStore(module) {
    const state = {
        cancelList: null,
        cancelMap: null,
        hasMap: ref(true),
        showMap: ref(!util.isMobile),
        featureListingName: ref(''),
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
        condition: reactive(module.initialCondition || {}),
        uiConfig: reactive({}),
        sold: ref(false),
        // map variable
        map: ref(null),
        zoom: ref(10),
        mapSyncList: ref(false),
        rect: null,
        mapSyncType: ref('polygon'),  // mapArea, polygon, radius
        mapPath: ref(''),
        needMapPath: computed(()=>{
            return [ 'polygon'].includes(state.mapSyncType.value)
        }),
        mapRadius: ref([]),
        polygonPath: ref([]),
        markerData: reactive({
            aggregation: [],
            house: [],
            school: [],
            activeHouse: null,
            activeHouseKey: 1
        }),
        drawing: ref(false),
        geometry: ref([]),
        // other scene config
        shortCodeConfig: ref({}),
        isShortCode: computed(()=>!!state.shortCodeConfig.value.layout)
    }
    const methods = {
        searchList(){

        },
        searchMap(){

        }
    }
    const helper = {
        formatCondition() {
            let condition = {}
            for(let key in state.condition) {
                let value = state.condition[key]
                if(state.uiConfig[key] && state.uiConfig[key].sqft === 'acre') {
                    value = value.split(',').map(e => +e ? (+e) * 43560 : '').toString()
                }
                if(isValidValue(value)) {
                    condition[key] = value
                }
            }
            state.address.value = ''
            if(condition.location && state.mapSyncList.value === false) {
                const allAddress = Object.values(condition.location).reduce((res, cur) => res.concat(cur),[])
                if(allAddress.length === 1) {
                    state.address.value = allAddress[0].split(',')[0]
                }
            }
            return condition
        },
        formatLocation(data) {
            if(state.mapSyncType.value === 'polygon') {
                let newCondition = helper.formatCondition()
                newCondition.location = { mapPath: state.mapPath.value}
                data.condition = JSON.stringify(newCondition)
            } else if(state.mapSyncType.value === 'radius') {
                let newCondition = helper.formatCondition()
                newCondition.location = { mapRadius: state.mapRadius.value}
                data.condition = JSON.stringify(newCondition)
            }
        },
        dealAggregationData(list) {
            list.forEach(item => {
                item.key = `key-${item.latitude}${item.longitude}${Date.now()}`
                item.lat = +item.latitude
                item.lng = +item.longitude
                if(Array.isArray(item.bounds)) {
                    item.bounds = item.bounds.map(point => {
                        return {
                            lat: point.latitude,
                            lng: point.longitude
                        }
                    })
                }
            })
            return list
        },
        dealHouseData(list) {
            list = list.filter(item => !getHouseProtected(item))
            function getMinPrice(items) {
                return items.reduce((pre, cur) => {
                    if(pre === null) {
                        return cur
                    }
                    let prePrice = pre.soldPrice || pre.price
                    let curPrice = cur.soldPrice || cur.price
                    return curPrice < prePrice ? cur : pre
                }, null)
            }

            const listings = Latlng.generateDataByLatlng(list);
            listings.forEach(item => {
                const min = getMinPrice(item.items)
                item.key = `key-${item.lat}${item.lng}${Date.now()}`
                item.price = min.soldPrice || min.price
                item.nodisclosureDes = min.nodisclosureDes
                item.items.forEach(e => formatHouse(e))
            })
            return listings
        },
        getRect() {
            const box = state.map.value.getViewModel().getLookAtData().bounds.getBoundingBox()
            if (box) {
                return `${box.getTop()},${box.getLeft()},${box.getBottom()},${box.getRight()}`
            }
        },
        toggleMap() {
            state.showMap.value = !state.showMap.value
            state.currPage.value = 1
            state.pageSize.value = state.showMap.value ? 12 : 24
            helper.toggleClass()
        }
    }
    const data = {
        counts: 0,
    };
    state.counts.value = data.counts || 0
    state.mlsList = reactive(data.mls_list)
    state.searchType.value = data.searchType
    state.totalPage.value = data.totalPage || 0
    state.sold.value = data.sold
    state.hasMap.value = data.hasMap
    state.shortCodeConfig.value = data.shortcode_config || {}
    state.featureListingName.value = data.featureListingName || ''

    return {
        ...state,
        ...methods,
        formatCondition: helper.formatCondition,
        formatLocation: helper.formatLocation,
        getRect: helper.getRect,
        toggleMap: helper.toggleMap,
        toggleClass: helper.toggleClass,
        dealHouseData: helper.dealHouseData
    }
}
export default function initStore(module) {
    return createStore(module)
}