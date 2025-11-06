<template>
  <div class="site-map here-map" ref="rootRef" :class="['standard',{ mobile: isMobile}]">
    <div class="map-box" ref="mapbox"></div>
    <template v-if="mapReady">
      <tool-zoom class="map-tool" :map="map" :map-config="mapConfig"></tool-zoom>
      <tool-nearby class="map-tool" :map="map" :map-config="mapConfig"></tool-nearby>
      <tool-map-type class="map-tool" :map="map" :map-config="mapConfig"></tool-map-type>
      <slot></slot>
    </template>
  </div>
</template>

<script setup>
import util from '@/util'
import ToolZoom from './tools/zoom.vue'
import ToolNearby from './tools/nearby.vue'
import ToolMapType from './tools/map-type.vue'
import { useMap } from './useMap.js'
import { isMobile } from '@/util'
provide('isMobile', isMobile)
const preventDefaultProxy = (event) => {
    const oldPreventDefault = Event.prototype.preventDefault;
    Event.prototype.preventDefault = function() {
      // console.log('preventDefault', this.target);
        try {
          if(this.target && this.target.closest){
            if(this.target.closest('#open_radius_search_form')){
              return;
            }
            if(this.target.closest('.marker-dom')){
              return;
            }
          }
        } catch (e) {
            // preventDefault 生效
            return oldPreventDefault.apply(this, arguments);
        }
        // preventDefault 生效
        return oldPreventDefault.apply(this, arguments);
    };
}

const emits = defineEmits(['init'])
const mapbox = useTemplateRef('mapbox')
const mapReady = ref(false)
const { config, center, boundary, geometry} = defineProps({
  config: Object,
  center: {
    type: Object, default: () => {}
  },
  boundary: {type: Array, default: () => []},
  geometry: {type: Array, default: () => []}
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
const isSafari = window.safari !== undefined && navigator.vendor.includes("Apple");
onMounted(() => {
  if(isSafari) { // Safari 有bug
    rootRef.value.style.height = rootRef.value.parentNode.clientHeight || 600 + 'px'
  }
  initMap()
  preventDefaultProxy();
})
provide('mapbox', mapbox)

let map = null

function initMap() {
  prepareMap.then(([maps]) => {
    const layer = maps.baseLayer;
    layer.setMin(mapConfig.minZoom);
    layer.setMax(mapConfig.maxZoom);
    mapConfig.streetLayer = maps.baseLayer;
    mapConfig.satelliteLayer = maps.satelliteLayer
    mapConfig.engineType = window.H.Map.EngineType['HARP'];
    if (center && center.lat && center.lng) {
      mapConfig.center = center
    }
    map = new maps.H.Map(mapbox.value, layer, mapConfig);
    new maps.H.mapevents.Behavior(
        new maps.H.mapevents.MapEvents(map)
    );
    mapReady.value = true
    console.log('initMap')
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

  if(center) {
    watch(()=>center.lat, ()=>{
      setCenter(center)
    })
  }
  watch(()=>boundary, ()=>{
    fitBoundary(boundary)
  })
  watch(()=>geometry, ()=>{
    drawPolygon(geometry)
  })
}

</script>
<style lang="scss">
@use './css/standard/index.scss' as *;
</style>
