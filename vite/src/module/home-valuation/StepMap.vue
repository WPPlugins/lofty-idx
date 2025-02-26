<template>
  <map-here v-if="renderMap" class="step-map-container"
            :config="mapConfig"
            @init="initMap"
  >
    <tool-fullscreen class="map-tool" :map="map"></tool-fullscreen>
    <marker-icon :data="location" :map="map"></marker-icon>
  </map-here>
</template>

<script setup>
import MapHere from '@/components/map-here/index.vue';
import ToolFullscreen from '@/components/map-here/tools/fullscreen.vue';
import MarkerIcon from "@/components/map-here/markers/icon.vue";
import http from "@/api/index.js";
const { address } = defineProps({ address: String })

getMapCenter()
const mapConfig = {
  zoom: 14,
  center: {
    lat: 0,
    lng: 0,
  }
}
const renderMap = ref(false)
const location = reactive({
  name: address,
  lat: 0,
  lng: 0,
  icon: 'lofty-icon-location_02',
  iconColor: 'rgba(240, 69, 76, 1)'
})
async function getMapCenter() {
  const params = {
    query: address
  }
  const { data } = await http.get('/search/home-j/here-api/geoPoint', {data: params})
  if(data && data.lng) {
    mapConfig.center.lng = data.lng
    mapConfig.center.lat = data.lat
    location.lat = data.lat
    location.lng = data.lng
    renderMap.value = true
  }
}
const map = ref(null)
function initMap(mapView) {
  map.value = mapView
}
</script>
<style lang="scss">
.step-map-container.site-map.standard .marker-icon .marker-pop{
  display: block!important;
  background-color: rgba(32, 36, 55, 1);
  p {
    color: #fff !important;
    font-size: 12px;
  }
  .pointer {
    border-top-color: rgba(32, 36, 55, 1);
  }
}
.step-map-container.mobile {
  height: 200px!important;
  .lofty-icon-satellite.map-tool {
    display: none;
  }
  .fullscreen-tool.map-tool {
    right: 10px;
    top: 10px;
  }
}
.step-map-container {
  .nearby.map-tool {
    display: none;
  }
  .zoom.map-tool {
    bottom: 20px;
    width: 40px;
    height: 80px;
  }
  .fullscreen-tool.map-tool {
    width: 40px!important;
    height: 40px!important;
    line-height: 40px!important;
    font-size: 18px!important;
  }
}
</style>