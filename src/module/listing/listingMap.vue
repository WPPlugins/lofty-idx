<template>
  <map-here v-if="renderMap"
            @init="initMap"
            :config="config"
            :center="newCenter"
            :boundary="boundary"
            :geometry="geometry"
            :class="{drawing: drawing }"
  >
    <tool-search class="map-tool"></tool-search>
    <tool-school v-if="!sold" class="map-tool"></tool-school>
    <tool-draw class="map-tool" :class="{'draw-is-sold': sold}" :map="map"></tool-draw>
    <div id="tip"></div>
    <div class="marker-box aggre">
      <marker-aggre v-for="item in markerData.aggregation" :key="item.key" :map="map"
                    class="map-marker" :data="item" v-model:active="markerActiveMap.aggre"/>
    </div>
    <div class="marker-box house">
      <marker-house v-for="item in markerData.house" :key="item.key" :map="map"
                    class="map-marker" :data="item" v-model:active="markerActiveMap.house"/>
      <marker-house v-if="markerData.activeHouse" :map="map"
                    :key="markerData.activeHouseKey" class="map-marker active-house"
                    :data="markerData.activeHouse"/>
    </div>
    <div class="marker-box school">
      <marker-school v-for="item in markerData.school" :key="item.key" :map="map"
                     class="map-marker" :data="item" v-model:active="markerActiveMap.school"/>
    </div>
  </map-here>
</template>

<script setup>
import http from '@/api'
import util from "@/util";
import store from './store.js'
import MapHere from '@/components/map-here/index.vue'
import ToolDraw from "@/components/map-here/tools/draw.vue";
import ToolSearch from "@/components/map-here/tools/search.vue";
import ToolSchool from "@/components/map-here/tools/school.vue";
import MarkerHouse from "@/components/map-here/markers/house.vue";
import MarkerSchool from "@/components/map-here/markers/school.vue";
import MarkerAggre from "@/components/map-here/markers/aggre.vue";
const props = defineProps({ id: String })
const {
  module,
  zoom,
  map,
  sold,
  rect,
  geometry,
  drawing,
  searchMap,
  listings,
  markerData,
  mlsList,
  condition,
  showMap,
  mapSyncType,
  dealHouseData
} = store[props.id]
const markerActiveMap = reactive({
  aggre: '',
  house: '',
  school: ''
})
provide('isMobile', util.isMobile)
provide('store', store[props.id])
const renderMap = ref(false)
const newCenter = reactive({
  lat: 0,
  lng: 0
})
const config = {
  minZoom: 4,
  maxZoom: 20,
  zoom: zoom.value,
  center: {
    lat: 40.00267,
    lng: -75.3057
  }
}
getMapCenter()
async function getMapCenter() {
  const center = module.getModuleData().mapCenter
  if (rect) {
    const arr = rect.split(',')
    config.center.lat = (+arr[0] + +arr[2]) / 2
    config.center.lng = (+arr[1] + +arr[3]) / 2
  } else if (center) {
    config.center.lng = +center.lng
    config.center.lat = +center.lat
    config.zoom = 11
    zoom.value = 11
  } else {
    const res = await http.get('search/centerPoint')
    if(res.centerLatitude && res.centerLongitude) {
      config.center.lat = res.centerLatitude
      config.center.lng = res.centerLongitude
      zoom.value = res.zoom
    }
  }
  renderMap.value = true
}

const Geo_Keys = ['city', 'zipCode', 'neighborhood']
function watchConditionChange() {
  watch([condition, showMap], async () => {
    if(!showMap.value) {
      return
    }
    const location = condition.location || {}
    const keys = Object.keys(location).filter(key => key !== 'mapPath' && key !== 'mapRadius')
    if(keys.length > 0) {
      await getLocationSearch(location)
    }
    if(Geo_Keys.some(key => !!location[key])) {
      getGeometry(location)
    } else {
      geometry.value = []
    }
    searchMap()
  }, {
    immediate: true
  })
}

watch(listings, () => {
  const houseList = module.$all('.lofty-listing .lofty-house-item')
  Array.from(houseList).forEach(item => {
    item.onmouseenter = (e) => {
      const id = e.target.getAttribute('house-id')
      const house = listings.value.find(item => String(item.id) === id)
      const arr = dealHouseData([JSON.parse(JSON.stringify(house))])
      markerData.activeHouse = arr[0]
      markerData.activeHouseKey = Date.now()
    }
})
})

// hideMap切换到showMap的时候，地图中心点应该切换到第一个房源的地方
watch(showMap, (val) => {
  if(val && listings.value[0]) {
    const house = listings.value[0]
    newCenter.lat = +house.latitude
    newCenter.lng = +house.longitude
  }
})

const boundary = ref([])
async function getLocationSearch(location) {
  const params = {
    mlsOrgIds: mlsList
  }
  for(let key in location) {
    let arr = location[key];
    // 如果地址有n个逗号隔开，比如321 ORCHARD WAY, Wayne, PA 19087，那么传给后端的要是321 ORCHARD WAY
    if(['streetAddress'].includes(key)) {
        arr = location[key].map(item => {
        return item.split(',')[0]
      })
    }
    params[key] = arr.join(';')
  }
  const { data } = await http.post('search/listing/locationSearch', { data: params })
  if(data && data.length === 2) {
    const [lng1, lng2, lat1, lat2] = [data[0].longitude, data[1].longitude, data[0].latitude, data[1].latitude]
    const lngMin = Math.min(lng1, lng2),
          lngMax = Math.max(lng1, lng2),
          latMin = Math.min(lat1, lat2),
          latMax = Math.max(lat1, lat2)
    boundary.value = [
      [lngMin, latMin],
      [lngMin, latMax],
      [lngMax, latMax],
      [lngMax, latMin]
    ]
  } else if(data.length === 1) {
    newCenter.lat = data[0].latitude
    newCenter.lng = data[0].longitude
    zoom.value = 18
    map.value.setZoom(18)
  }
}

// 绘制多边形区域
async function getGeometry(location) {
  const params = {};
  Geo_Keys.forEach((key) => {
    if(location[key]) {
      params[key] = location[key].join(';')
    }
  })
  const res = await http.get('search/hj/getBoundary', { data: params })
  geometry.value = res.geometry
}


const debounceSearch = util.debounce(searchMap, 300);
function initMap(mapView) {
  map.value = mapView
  mapView.addEventListener('dragend',  ()=>{
    if(['polygon', 'radius'].includes(mapSyncType.value)) {
      return
    }
    debounceSearch()
  });
  mapView.addEventListener('dbltap', (e)=>{
    let zoom = mapView.getZoom();
    let { viewportX, viewportY } = e.currentPointer;
    let point = mapView.screenToGeo(viewportX, viewportY);
    
    // 减少zoom增量，从+2改为+1
    const maxZoom = config.maxZoom || 20;
    const newZoom = Math.min(zoom + 1, maxZoom);
    
    mapView.getViewModel().setLookAtData(
        {
          position: point,
          zoom: newZoom
        },
        true
    );
    searchMap()
  })
  mapView.addEventListener('mapviewchangeend', ()=>{
    const newZoom = Math.round(map.value.getZoom())
    if(zoom.value !== newZoom) {
      zoom.value = newZoom
      debounceSearch()
    }
  })
  watchConditionChange()
}

</script>
<style>
.draw-is-sold {
  left: 20px !important;
}
</style>