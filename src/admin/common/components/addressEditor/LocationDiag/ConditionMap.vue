<template>
  <div class="lofty-condition-map">
    <map-here v-if="renderMap" :config="mapConfig" :center="newCenter" :geometry="geometry"
      :class="{ drawing: drawing }" @init="initMap">
      <tool-draw class="map-tool" :map="map" :isAutoStart="true"></tool-draw>
      <div id="tip"></div>
    </map-here>
    <div class="lofty-map-loading" v-if="mapLoading">
      <Loading :loading="true"></Loading>
    </div>
  </div>
</template>

<script setup>
import http from '@/api';
import MapHere from '@/components/map-here/index.vue';
import mapService from '@/components/map-here/js/service.js';
import ToolDraw from "@/components/map-here/tools/draw-polygon.vue";
import mapUtil, { safeSetLookAtData } from '@/components/map-here/js/mapUtil.js';
import Loading from "@/components/loading/index.vue";
import { inject, reactive, ref } from 'vue';
import util from '@/util/index.js';
const props = defineProps({});


const MapBoundary = ref(null)


const mapLoading = ref(false)

const store = inject('store');
const {
  zoom,
  map,
  geometry,
  drawing,
  condition,
  mapSyncType,
} = store;

const newCenter = reactive({
  lat: 0,
  lng: 0
})
const mapConfig = reactive({
  minZoom: 4,
  maxZoom: 20,
  zoom: zoom.value,
  center: {

  }
});




const getCenterPoint = async (value) => {
  let type = '';
  let key = '';
  if (value) {
    type = value.type || '';
    key = value.value || '';
  }

  try {
    if ((type && key) || (!type && !key)) {
      let resBun = await http.get(`/search/search-center/boundary`, { data: { keywordType: type, key: key } });
      let data = resBun.data || {};
      if (data.centerPoint || data.boundary) {
        let geoData = {
          boundary: data.boundary
        };
        if (data.centerPoint) {
          geoData.lat = data.centerPoint.lat;
          geoData.lng = data.centerPoint.lon;
        }
        return geoData;
      }
      if (data.key) {
        key = data.key;
      }
    }
  } catch (e) {
    console.error(e)
  }


  try {
    if (key) {
      let res = await mapService.geocode(key);
      if (res.center) {
        return res.center;
      }
    }
  } catch (e) {
    console.error(e)
  }

  try {
    const res = await http.get('search/centerPoint')
    if (res.centerLatitude && res.centerLongitude) {
      return {
        lat: res.centerLatitude,
        lng: res.centerLongitude,
        zoom: res.zoom
      }
    }
  } catch (e) {
    console.error(e)
  }
  return {
    lat: 40,
    lng: -80,
    zoom: 10
  }
}


function clearBoundary() {
  if (MapBoundary.value) {
    map.value.removeObject(MapBoundary.value);
    MapBoundary.value = null;
  }
}

function addGeoPolygon(boundaryData) {
  const linestring = new window.H.geo.LineString();
  const linestringArr = [];
  boundaryData.forEach((itemBoundary, index) => {
    if (
      util.isArray(itemBoundary) &&
      (util.isObject(itemBoundary[0]) || util.isArray(itemBoundary[0]))
    ) {
      if (index === 0) {
        itemBoundary.forEach(point => {
          linestring.pushPoint(
            util.isArray(point)
              ? {
                lng: point[0],
                lat: point[1]
              }
              : point
          );
        });
      } else {
        const itemLine = new window.H.geo.LineString();
        itemBoundary.forEach(point => {
          itemLine.pushPoint(
            util.isArray(point)
              ? {
                lng: point[0],
                lat: point[1]
              }
              : point
          );
        });
        linestringArr.push(itemLine);
      }
    } else {
      linestring.pushPoint(
        util.isArray(itemBoundary)
          ? {
            lng: itemBoundary[0],
            lat: itemBoundary[1]
          }
          : itemBoundary
      );
    }
  });
  const geoPolygon = new window.H.geo.Polygon(linestring, linestringArr);
  return geoPolygon;
}


const setBoundary = (boundary) => {
  const color = {
    fillColor: "rgba(3,201,255,0.2)",
    lineWidth: 3,
    strokeColor: "rgba(3,201,255,0.8)"
  };
  let bound = null;

  if (util.isArray(boundary) || (util.isObject(boundary) && !boundary.coordinates)) {
    let boundaryData = [];
    let type = 'Polygon';

    if (util.isArray(boundary)) {
      boundaryData = boundary;
      let maxLength = 0;
      boundaryData.forEach((itemBoundary, index) => {
        if (itemBoundary.length > maxLength) {
          maxLength = itemBoundary.length;
          if (index !== 0) {
            type = 'MultiPolygon';
          }
        }
      });
    } else {
      type = boundary.type || type;
      boundaryData = boundary.data || [];
    }
    if (type === 'MultiPolygon') {
      const geoPolygonArr = [];
      boundaryData.forEach(boundDataItem => {
        geoPolygonArr.push(addGeoPolygon(boundDataItem));
      });
      const multiPolygon = new window.H.geo.MultiPolygon(
        geoPolygonArr
      );
      bound = new window.H.map.Polygon(multiPolygon, {
        style: color
      });
    } else {
      bound = new window.H.map.Polygon(
        addGeoPolygon(boundaryData),
        {
          style: color
        }
      );
    }
  } else {
    let wktData = '';
    if (util.isObject(boundary)) {
      wktData = mapUtil.polygonToWKT(boundary);
    } else {
      wktData = boundary;
    }
    const polygon = window.H.util.wkt.toGeometry(wktData);
    bound = new window.H.map.Polygon(polygon, {
      style: color
    });
  }
  clearBoundary();
  MapBoundary.value = bound;
  map.value.addObject(bound);
  map.value.getViewModel().setLookAtData({
    bounds: bound.getBoundingBox()
  }, false);

  let onceListener = () => {
    map.value.removeEventListener('mapviewchangeend', onceListener);
    onceListener = null;
    const mapZoom = Math.floor(map.value.getZoom());
    map.value.setZoom(mapZoom, true);
  };
  map.value.addEventListener('mapviewchangeend', onceListener);
}


const setCenterPoint = (value) => {
  mapLoading.value = true
  return getCenterPoint(value).then(res => {
    if (res.boundary) {
      if (map.value) {
        setBoundary(res.boundary)
      }
      return res;
    }

    newCenter.lat = res.lat
    newCenter.lng = res.lng
    mapConfig.center.lat = res.lat
    mapConfig.center.lng = res.lng
    mapConfig.zoom = res.zoom || 10
    zoom.value = res.zoom || 10;
    return res;
  }).finally(() => {
    mapLoading.value = false
  })
}




function initMap(mapView) {
  map.value = mapView
  mapView.addEventListener('dragend', () => {
    if (['polygon', 'radius'].includes(mapSyncType.value)) {
      return
    }
  });
  mapView.addEventListener('dbltap', (e) => {
    let zoom = mapView.getZoom();
    let { viewportX, viewportY } = e.currentPointer;
    let point = mapView.screenToGeo(viewportX, viewportY);

    // 减少zoom增量，从+2改为+1，并添加最大值检查
    const maxZoom = mapConfig.maxZoom || 20;
    const newZoom = Math.min(zoom + 1, maxZoom);

    mapView.getViewModel().setLookAtData(
      {
        position: point,
        zoom: newZoom
      },
      true
    );
  })
  mapView.addEventListener('mapviewchangeend', () => {
    const newZoom = Math.round(map.value.getZoom())
    if (zoom.value !== newZoom) {
      zoom.value = newZoom
    }
  });

}


const renderMap = ref(false)


defineExpose({
  setCenterPoint
});

onMounted(() => {
  setCenterPoint().then(() => {
    renderMap.value = true
  })
})

</script>
<style lang="scss" scoped>
.lofty-condition-map {
  height: 100%;
  width: 100%;
  position: relative;
  :deep(.map-tool.draw) {
    left: 20px;
  }
  .lofty-map-loading{
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.2);
    z-index: 2;
  }
}
</style>