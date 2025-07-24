<template>
    <div class="draw">
        <div class="btn-lofty">
            <div v-if="!showTip" class="btn-lofty-select"
                @mouseenter="handleMouseenter"
                @mouseleave="handleMouseleave"
                @click="handleClick"
                :class="{ unfold: showSelectDraw }"
            >
                <span class="btn-lofty-txt">Draw</span>
                <span class="lofty_iconfont lofty-icon-arrow-down"></span>
                <div class="select-item" v-show="showSelectDraw">
                    <p v-if="showPolygon" @click="startDraw">Polygon</p>
                    <p v-if="showRadius" @click="openDrawCircle">Radius</p>
                    <div class="opacity"></div>
                </div>
            </div>
            <span v-else class="btn-lofty-txt clear" @click="clearDraw">Clear</span>
        </div>
        <circle-search v-if="showCircle" :map="map" :clearKey="clearKey"
            :data="location"
            :radius="circleRadius"
            @updateCircle="updateCircle"
        />
    </div>
</template>
<script>
import { createApp } from 'vue';
import mapUtil from '../js/mapUtil';
import util from '@/util';
import circleSearch from './components/circle.vue';
import tip from './components/tip.vue';
const MAX_DRAW_NUM = 35;

export default {
    inject: ['store', 'isMobile', 'mapbox'],
    props: {
      map: Object,
      showPolygon: {
        type: Boolean,
        default: true
      },
      showRadius: {
        type: Boolean,
        default: true
      }
    },
    data() {
        return {
            path: [],
            lines: [],
            points: [],
            showTip: false,
            drawing: false,
            outPath: [],
            showSelectDraw: false,
            showCircle: false,
            location: null,
            circleRadius: 1,
            timer: null,
            clearKey: 1
        };
    },
    watch: {
        mapSyncType: {
          handler(val) {
            if (this.map && (val === 'mapArea' || !val)) {
              this.clearDraw();
            }
          }
        },
        outPath() {
            if (this.outPath && this.outPath.length > 0) {
                let outPath = JSON.stringify(this.outPath);
                this.store.polygonPath.value = JSON.parse(outPath)
                this.store.mapSyncType.value = 'polygon'
                this.store.mapSyncList.value = true
                this.store.geometry.value = []
                this.store.condition.location = {}
            } else {
              if(this.mapSyncType === 'mapArea') {
                return
              }
              this.store.mapPath.value = ''
              this.store.mapSyncType.value = ''
              this.store.mapSyncList.value = false
              this.store.searchMap()
              this.store.searchList()
            }
        },
    },
    computed: {
        mapSyncType() {
          return this.store.mapSyncType.value
        },
    },
    methods: {
        // for web
        handleMouseenter(){
            if (this.isMobile) return;
            clearTimeout(this.timer);
            this.showSelectDraw = true;
        },
        handleMouseleave(){
            if (this.isMobile) return;
            this.timer = setTimeout(()=>{
                this.showSelectDraw = false;
            }, 300)
        },

        // for mobile
        handleClick(){
            if (!this.isMobile) return;
            this.showSelectDraw = !this.showSelectDraw;
        },
        outsidetouchstart() {
            if (!this.isMobile) return;
            this.showSelectDraw = false;
        },
        startDraw() {
            if (this.store.drawing.value) return;
            this.store.drawing.value = true;
            this.showTip = true;
            if (!this.tapCb) {
                this.tapCb = evt => {
                    var coord = this.map.screenToGeo(
                        evt.currentPointer.viewportX,
                        evt.currentPointer.viewportY
                    );
                    this.addPoint(coord);
                };
            }
            if (!this.pointermoveThrottle) {
                this.pointermoveThrottle = util.throttle(evt => {
                    var coord = this.map.screenToGeo(
                        evt.currentPointer.viewportX,
                        evt.currentPointer.viewportY
                    );
                    this.hoverPoint(coord);
                }, 200);
            }
            if (!this.pointermoveCb) {
                this.pointermoveCb = evt => {
                    this.pointermoveThrottle(evt);
                };
            }
            this.createTip();
            this.map.addEventListener('pointerdown', this.tapCb);
            this.map.addEventListener('pointermove', this.pointermoveCb);
        },
        endDraw() {
            this.store.drawing.value = false;
            this.showTip = true;
            if (this.tapCb) {
                this.map.removeEventListener('pointerdown', this.tapCb);
            }
            if (this.pointermoveCb) {
                this.map.removeEventListener('pointermove', this.pointermoveCb);
            }
            this.clearDashedLine();
            this.destroyTip();
        },
        clearDraw() {
            this.path = [];
            this.outPath = [];
            this.endDraw();
            this.stopListenDragPoint();
            if (this.mainGroup) {
                this.pointGroup && this.mainGroup.removeObject(this.pointGroup);
                this.mapPolygon && this.mainGroup.removeObject(this.mapPolygon);
                this.mapPolyline &&
                    this.mainGroup.removeObject(this.mapPolyline);
                this.map.removeObject(this.mainGroup);
            }
            this.mainGroup = null;
            this.pointGroup = null;
            this.mapPolygon = null;
            this.mapPolyline = null;
            this.geoLineString = null;
            this.clearKey = Date.now();
            setTimeout(()=>{
              this.showCircle = false;
            }, 100)
            this.showTip = false;
            this.store.drawing.value = false;
            if(this.mapSyncType !== 'mapArea') {
              this.store.removeMapTag();
            }
            this.destroyTip();
            this.showSelectDraw = false
        },
        addLineStringPoint(latLng) {
            if (!this.geoLineString) {
                this.geoLineString = new window.H.geo.LineString();
            }
            this.geoLineString.pushLatLngAlt(latLng.lat, latLng.lng, 0);
        },

        closeLineString(geoLineString) {
            var firstPoint = geoLineString.toGeoJSON().coordinates[0];
            geoLineString.pushLatLngAlt(
                firstPoint[1],
                firstPoint[0],
                firstPoint[2]
            );
            //  tags added by yourself
            this.geoLineString.isClosed = true;
        },

        //  initialization draw object ( Be careful not to double-initialize )
        initDraw() {
            //  collection of points
            this.pointGroup = new window.H.map.Group({
                visibility: true
            });
            //  overall
            this.mainGroup = new window.H.map.Group({
                volatility: true, // mark the group as volatile for smooth dragging of all it's objects
                objects: [this.pointGroup]
            });
            this.map.addObject(this.mainGroup);
        },

        //  draw dots
        drawPoint(latLng, index) {
            //  draw anchor
            var svgCircle = `<svg width="12" height="12" version="1.1" xmlns="http://www.w3.org/2000/svg">
            <circle stroke="#fff" fill="rgb(25,25,25)" stroke-width="2" cx="6" cy="6" r="5"/>
            </svg>`;
            var point = new window.H.map.Marker(latLng, {
                icon: new window.H.map.Icon(svgCircle, {
                    anchor: { x: 6, y: 6 }
                })
            });
            point.draggable = true;
            point.setData({ index });
            this.pointGroup.addObject(point);
        },

        //  draw a line
        drawLines(geoLineString) {
            if (this.mapPolyline) {
                this.mapPolyline.setGeometry(geoLineString);
            } else {
                //  Polygon wire operand
                this.mapPolyline = new window.H.map.Polyline(geoLineString, {
                    style: {
                        lineWidth: 2,
                        strokeColor: getComputedStyle(document.documentElement).getPropertyValue('--lofty-map-polygon-borderColor') || 'rgb(25, 25, 25)'
                    }
                });
                this.mainGroup.addObject(this.mapPolyline);
            }
        },

        //  draw polygon
        drawPolygon(geoLineString) {
            var geoPolygon = new window.H.geo.Polygon(geoLineString);
            if (this.mapPolygon) {
                this.mapPolygon.setGeometry(geoPolygon);
            } else {
                //  Polygon area operand
                this.mapPolygon = new window.H.map.Polygon(geoPolygon, {
                    style: {
                      fillColor: getComputedStyle(document.documentElement).getPropertyValue('--lofty-map-polygon-bgColor') || 'rgba(25, 25, 25, 0.2)',
                      lineWidth: 0
                    }
                });
                // this.mapPolygon.draggable = true;
                this.mainGroup.addObject(this.mapPolygon);
            }
        },

        // tap hour ,  draw points and their associated lines , polygon
        addPoint(latLng) {
            var length = this.path.length;
            //  if the first point ,  Initialize first
            if (length === 0) {
                this.initDraw();
            }
            //  Closure judgment
            if (length >= 3 && this.closeToFirstPoint(latLng)) {
                this.closePath();
                return;
            }
            if (length >= MAX_DRAW_NUM) {
                util.toast(`Maximum support for ${MAX_DRAW_NUM} strokes`);
                return;
            }
            var curIndex = this.path.length;
            //  record the point at path middle ,  and update lineString
            this.path.push(latLng);
            this.addLineStringPoint(latLng);
            length++;

            this.drawPoint(latLng, curIndex);

            if (length >= 2) {
                this.drawLines(this.geoLineString);
                if (length >= 3) {
                    this.drawPolygon(this.geoLineString);
                }
            }
        },

        //  is near the first point ( There will be an adsorption effect nearby )
        closeToFirstPoint(latLng) {
            var path = this.path;
            var distance = mapUtil.distance(path[0], latLng);
            var L = 0.000003 * Math.pow(2, 22 - this.map.getZoom());
            return distance < L;
        },

        //  draw a dotted line
        drawDashedLine(latLng1, latLng2) {
            var dashedLine = new window.H.geo.LineString();
            dashedLine.pushLatLngAlt(latLng1.lat, latLng1.lng, 0);
            dashedLine.pushLatLngAlt(latLng2.lat, latLng2.lng, 0);
            if (this.tempDashedline) {
                this.tempDashedline.setGeometry(dashedLine);
            } else {
                this.tempDashedline = new window.H.map.Polyline(dashedLine, {
                    style: {
                        lineWidth: 2,
                        strokeColor: getComputedStyle(document.documentElement).getPropertyValue('--lofty-map-polygon-borderColor') || 'rgb(25, 25, 25)',
                        lineDash: [2, 4]
                    }
                });
                this.mainGroup.addObject(this.tempDashedline);
            }
        },

        //  delete dotted line
        clearDashedLine() {
            if (this.tempDashedline) {
                setTimeout(() => {
                    this.mainGroup &&
                        this.mainGroup.removeObject(this.tempDashedline);
                    this.tempDashedline = null;
                }, 210);
            }
        },

        // hover hour ,  add dotted line , update polygon
        hoverPoint(latLng) {
            var length = this.path.length;
            if (length >= 1) {
                //  Determine whether it is near the first point ,  ready to close
                if (length >= 3 && this.closeToFirstPoint(latLng)) {
                    latLng = this.path[0];
                }
                //  draw a dotted line
                var lastPoint = this.path[this.path.length - 1];
                this.drawDashedLine(lastPoint, latLng);
                //  update polygon
                if (length >= 2) {
                    this.geoLineString.pushLatLngAlt(latLng.lat, latLng.lng, 0);
                    this.drawPolygon(this.geoLineString);
                    var n = this.geoLineString.getPointCount();
                    this.geoLineString.removePoint(n - 1);
                }
            }
        },

        //  click on the first point ， closed path
        closePath() {
            this.closeLineString(this.geoLineString);
            this.drawLines(this.geoLineString);
            this.outPath = this.path;
            this.endDraw();
            this.listenDragPoint();
        },

        //  Listen for anchor point dragging
        listenDragPoint() {
            if (!this.pointGroup) {
                return;
            }
            if (!this.pointerenterCb) {
                this.pointerenterCb = () => {
                    document.body.style.cursor = 'pointer';
                };
            }
            this.pointGroup.addEventListener(
                'pointerenter',
                this.pointerenterCb,
                true
            );

            if (!this.pointerleaveCb) {
                this.pointerleaveCb = () => {
                    document.body.style.cursor = 'default';
                };
            }
            this.pointGroup.addEventListener(
                'pointerleave',
                this.pointerleaveCb,
                true
            );

            if (!this.dragCb) {
                this.dragCb = evt => {
                    var pointer = evt.currentPointer,
                        geoPoint = this.map.screenToGeo(
                            pointer.viewportX,
                            pointer.viewportY
                        );
                    //  move the point to new coordinates
                    evt.target.setGeometry(geoPoint);
                    //  renew geoLineString
                    var index = evt.target.getData()['index'];
                    this.geoLineString.removePoint(index);
                    this.geoLineString.insertPoint(index, geoPoint);
                    //  if the first point ,  and is closed ,  Also move the last point
                    if (index === 0 && this.geoLineString.isClosed) {
                        var lastIndex = this.geoLineString.getPointCount() - 1;
                        this.geoLineString.removePoint(lastIndex);
                        this.geoLineString.pushPoint(geoPoint);
                    }
                    //  update polygon
                    this.drawLines(this.geoLineString);
                    this.drawPolygon(this.geoLineString);

                    // stop propagating the drag event, so the map doesn't move
                    evt.stopPropagation();
                };
            }
            this.pointGroup.addEventListener('drag', this.dragCb, true);
            if (!this.dragendCb) {
                this.dragendCb = evt => {
                    var pointer = evt.currentPointer,
                        geoPoint = this.map.screenToGeo(
                            pointer.viewportX,
                            pointer.viewportY
                        );
                    var index = evt.target.getData()['index'];
                    this.path.splice(index, 1, geoPoint);
                    this.outPath = [...this.path];
                };
            }
            this.pointGroup.addEventListener('dragend', this.dragendCb, true);
        },

        //  Stop listening for anchor dragging
        stopListenDragPoint() {
            if (!this.pointGroup) {
                return;
            }
            if (this.pointerenterCb) {
                this.pointGroup.removeEventListener(
                    'pointerenter',
                    this.pointerenterCb,
                    true
                );
            }
            if (this.pointerleaveCb) {
                this.pointGroup.removeEventListener(
                    'pointerleave',
                    this.pointerleaveCb,
                    true
                );
            }
            if (this.dragCb) {
                this.pointGroup.removeEventListener('drag', this.dragCb, true);
            }
            if (this.dragendCb) {
                this.pointGroup.removeEventListener(
                    'dragend',
                    this.dragendCb,
                    true
                );
            }
        },

        // according to path draw polygon
        drawPath(path, look = false) {
            this.initDraw();
            this.path = path;
            this.geoLineString = new window.H.geo.LineString();
            path.forEach((latLng, index) => {
                this.geoLineString.pushLatLngAlt(latLng.lat, latLng.lng, 0);
                this.drawPoint(latLng, index);
            });
            this.closeLineString(this.geoLineString);
            this.drawLines(this.geoLineString);
            this.drawPolygon(this.geoLineString);
            this.listenDragPoint();
            this.showTip = true;
            if (look) {
              this.map.getViewModel().setLookAtData(
                  {
                    bounds: this.geoLineString.getBoundingBox()
                  },
                  true
              );
            }
        },
        // Draw a circle based on position and radius
        openDrawCircle({ location, radius }) {
            this.map?.clearBoundary?.();
            radius = radius || 1;
            this.circleRadius = radius;
            location = location || this.map.getCenter();
            let { lng, lat } = location;
            if (Object.prototype.toString.call(lng) === '[object Function]') {
                lng = lng();
                lat = lat();
            }
            this.location = { lng, lat };
            this.map.setCenter(this.location);
            this.showCircle = true;
            this.showTip = true;
            this.store.mapRadius.value = this.formatBackendQuery({ location: this.location, radius })
            this.store.mapSyncType.value = 'radius'
            this.store.mapSyncList.value = true
            this.store.geometry.value = []
            this.store.condition.location = {}
        },
        createTip() {
            this.destroyTip();
            if (this.mapbox) {
              const tipDom = this.mapbox.parentElement.querySelector('#tip')
              this.tipComp = createApp(tip, {
                onCancel: () => {
                  this.clearDraw();
                }
              })
              this.tipComp.mount(tipDom)
            }
        },
        destroyTip() {
            if (this.tipComp) {
              this.tipComp.unmount()
              this.tipComp = null;
            }
        },
        updateCircle({ location, radius }) {
            this.map.setCenter(location);
            this.circleRadius = radius;
            this.location = location;
            this.showCircle = false;
            this.$nextTick(() => {
                this.drawing = false;
                this.showCircle = true;
                this.showTip = true;
                this.store.mapRadius.value = this.formatBackendQuery({ location: this.location, radius })
                this.store.searchMap()
                this.store.searchList()
            });
        },
        formatBackendQuery({ location, radius }) {
            let paramObj = { originPoint: location, radius, unit: 'miles' };
            return [JSON.stringify(paramObj)];
        }
    },
    mounted() {
      if (this.store.polygonPath.value.length > 0) {
        this.drawPath(this.store.polygonPath.value, true);
      }
      if (this.store.mapRadius.value.length > 0) {
        let { originPoint: location, radius } = JSON.parse(this.store.mapRadius.value[0]);
        this.openDrawCircle({ location, radius }, false);
      }
    },
    components: { circleSearch }
};
</script>

<style lang="scss">
.map-tool.draw {
    left: 130px;
    top: 20px;
    border: solid 1px transparent;
    &:hover {
      border: solid 1px #111;
    }
    .map-draw-tip {
        position: absolute;
        display: flex;
        justify-content: space-between;
        right: 50px;
        top: 0;
        width: 450px;
        height: 30px;
        background-color: rgba(32, 36, 55, 0.95);
        box-shadow: 0 4px 8px 0 rgba(0, 10, 30, 0.2);
        color: white;
        line-height: 30px;
        font-size: 16px;
        padding: 0 30px;
        border-radius: 4px;
        box-sizing: border-box;
        z-index: 1;
        @media (max-width: 800px) {
            width: 280px;
            padding: 0 10px;
            font-size: 12px;
        }
        &:after {
            content: ' ';
            position: absolute;
            right: -5px;
            top: calc(50% - 5px);
            width: 0;
            height: 0;
            border-top: 5px solid transparent;
            border-left: 5px solid rgba(32, 36, 55, 0.95);
            border-bottom: 5px solid transparent;
        }
        .clear-draw {
            background-color: transparent;
            color: #ffffff;
            outline: none;
            padding: 0 0 1px 0;
            position: relative;
            text-decoration: underline;
        }
        p {
            line-height: 30px;
        }
    }
    .btn-lofty {
        padding: 11px 12px;
        text-align: center;
        display: block;
        background-color: #fff;
        position: relative;
        cursor: pointer;
        font-size: 0;
        .select-item {
            position: absolute;
            cursor: pointer;
            left: 0;
            top: calc(100% + 5px);
            background: #ffffff;
            box-shadow: 0 2px 5px rgba(32, 36, 55, 0.1);
            width: 140px;
            p {
                font-size: 14px;
                font-family: var(--font-normal);
                padding: 13px 20px;
                text-align: left;
                &:hover {
                  background: rgb(248,248,248);
                }
            }
            .opacity {
                position: absolute;
                bottom: 100%;
                left: 0;
                height: 5px;
                opacity: 0;
                width: 100%;
                &:hover {
                    .select-item {
                        display: block;
                    }
                }
            }
            &:hover {
                display: block;
            }
        }
        .btn-lofty-select{
            .lofty_iconfont {
                font-size: 12px;
                .up {
                    display: inline-block;
                    transform: rotate(180deg);
                }
            }
            &.unfold {
                .lofty_iconfont.lofty-icon-arrow-down {
                    transform: rotate(180deg);
                    display: inline-block;
                }
            }
        }
        .btn-lofty-txt {
            margin-right: 10px;
            font-size: 14px;
            &.clear {
                margin-right: 0;
            }
        }
    }
    
}
</style>
