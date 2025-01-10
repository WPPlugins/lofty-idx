<template>
  <div class="site-map here-map" ref="rootRef" :class="[{drawing: drawing },'standard',{ mobile: isMobile}]">
    <div class="map-box" ref="mapbox"></div>
    <template v-if="mapReady">
      <tool-zoom class="map-tool" :map="map" :map-config="mapConfig"></tool-zoom>
      <tool-nearby class="map-tool" :map="map" :map-config="mapConfig"></tool-nearby>
      <tool-map-type class="map-tool" :map="map" :map-config="mapConfig"></tool-map-type>
      <tool-search class="map-tool"></tool-search>
      <tool-school class="map-tool"></tool-school>
      <tool-draw class="map-tool" :map="map"></tool-draw>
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
      <slot></slot>
    </template>
    <div id="tip"></div>
  </div>
</template>

<script setup>
import util from '@/util'
import ToolZoom from './tools/zoom.vue'
import ToolNearby from './tools/nearby.vue'
import ToolMapType from './tools/map-type.vue'
import ToolSearch from './tools/search.vue'
import ToolSchool from './tools/school.vue'
import ToolDraw from './tools/draw.vue'
import MarkerAggre from './markers/aggre.vue'
import MarkerHouse from './markers/house.vue'
import MarkerSchool from './markers/school.vue'
import { useMap } from './useMap.js'

const isMobile = inject('isMobile')
const emits = defineEmits(['init'])
const mapbox = useTemplateRef('mapbox')
const mapReady = ref(false)
const { config, markerData, center, boundary, geometry, drawing} = defineProps({
  config: Object,
  markerData: Object,
  center: {
    type: Object, default: () => {}
  },
  boundary: {type: Array, default: () => []},
  geometry: {type: Array, default: () => []},
  drawing: Boolean
})
const markerActiveMap = reactive({
  aggre: '',
  house: '',
  school: ''
})
const mapConfig = Object.assign({
  pixelRatio: window.devicePixelRatio || 1,
  minZoom: 4,
  maxZoom: 20,
  fullscreenControl: !isMobile,
  zoom: 14,
  center: {},
  satelliteLayer: '',
  streetLayer: ''
}, config)

let prepareMap = []
onBeforeMount(() => {
  prepareMap = Promise.all([util.getHereMapPs()])
})
const rootRef = useTemplateRef('rootRef')
const isSafari = /Safari/.test(navigator.userAgent) && !/Chrome/.test(navigator.userAgent);
onMounted(() => {
  if(isSafari) { // Safari 有bug
    rootRef.value.style.height = rootRef.value.parentNode.clientHeight || 600 + 'px'
  }
  initMap()
})
provide('mapbox', mapbox)

let map = null

function initMap() {
  prepareMap.then(([maps]) => {
    const defaultLayers = maps.platform.createDefaultLayers()
    const layer = defaultLayers.vector.normal.map;
    layer.setMin(mapConfig.minZoom);
    layer.setMax(mapConfig.maxZoom);
    mapConfig.streetLayer = layer
    mapConfig.satelliteLayer = defaultLayers.raster.satellite.map
    if (center.lat && center.lng) {
      mapConfig.center = center
    }
    let style = new window.H.map.Style(
        LoftyIdxUtils.public_url('normal.day.yaml'),
        'https://js.api.here.com/v3/3.1/styles/omv/miami/'
    );
    layer.getProvider().setStyle(style);
    map = new maps.H.Map(mapbox.value, layer, mapConfig);
    new maps.H.mapevents.Behavior(
        new maps.H.mapevents.MapEvents(map)
    );
    mapReady.value = true
    emits('init', map, maps)
    initWatchEvents(map, maps)
  })
}
function initWatchEvents(map, maps) {
  const {
    resizeMap,
    fitBoundary,
    drawPolygon,
    setCenter
  } = useMap(map, maps, mapbox.value)
  resizeMap()

  watch(()=>center.lat, ()=>{
    setCenter(center)
  })
  watch(()=>boundary, ()=>{
    fitBoundary(boundary)
  })
  watch(()=>geometry, ()=>{
    drawPolygon(geometry)
  })
}

</script>
<style lang="scss">
@import './css/standard/index.scss';
</style>
