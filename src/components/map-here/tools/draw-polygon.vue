<template>
    <div class="draw-polygon">
        <span v-if="!showTip" 
        class="btn-lofty lofty_iconfont lofty-icon-edit_01"
        @click="startDraw">
            <span class="tip-text">Draw</span>
        </span>
        <span v-else class="btn-lofty  lofty_iconfont lofty-icon-delete1" @click="clearDraw">
        </span>
        <div class="draw-tip" v-show="path.length == 0 && showTip">
            <p>Click and drag to draw your search</p>
            <span class="cancel" @click="clearDraw">Cancel</span>
        </div>
    </div>
</template>
<script>

import mapUtil from '../js/mapUtil';
import util from '@/util';
const MAX_DRAW_NUM = 35;

export default {
    inject: ['store', 'isMobile', 'mapbox'],
    props: {
      map: Object,
      isAutoStart: {
        type: Boolean,
        default: false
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
            location: null,
            circleRadius: 1,
            timer: null,
            clearKey: 1
        };
    },
    watch: {
        mapSyncType: {
          handler(val) {
            if (this.map && (!val)) {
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
        },
        clearDraw() {
            this.path = [];
            this.outPath = [];
            this.endDraw();
            this.stopListenDragPoint();
            if (this.mainGroup) {
                console.log(this.mainGroup, this.pointGroup,this.mapPolygon,this.mapPolyline)
                this.pointGroup && this.mainGroup.removeObject(this.pointGroup);
                this.mapPolygon && this.mainGroup.removeObject(this.mapPolygon);
                this.mapPolyline && this.mainGroup.removeObject(this.mapPolyline);
                this.map.removeObject(this.mainGroup);
            }
            this.mainGroup = null;
            this.pointGroup = null;
            this.mapPolygon = null;
            this.mapPolyline = null;
            this.geoLineString = null;
            this.clearKey = Date.now();
            this.showTip = false;
            this.store.drawing.value = false;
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
              // 获取当前zoom，避免变化过大
              const bounds = this.geoLineString.getBoundingBox();

              this.map.getViewModel().setLookAtData(
                  {
                    maxZoom: 20,
                    minZoom: 4,
                    bounds,
                  },
                  false
              );
              let onceListener = () => {
                    this.map.removeEventListener('mapviewchangeend', onceListener);
                    onceListener = null;
                    const mapZoom = Math.floor(this.map.getZoom());
                    this.map.setZoom(mapZoom, true);
             };
            this.map.addEventListener('mapviewchangeend', onceListener);
              
            //   this.map.getViewModel().setLookAtData(
            //       {
            //         maxZoom: 20,
            //         minZoom: 4,
            //         bounds,
            //         zoom: currentZoom - 1
            //       },
            //       false
            //   );
            }
        }
    },
    mounted() {
      if (this.store.polygonPath.value.length > 0) {
        this.drawPath(this.store.polygonPath.value, true);
      }else if(this.isAutoStart){
        this.startDraw();
      }
    },
    components: {  }
};
</script>

<style lang="scss">
@use '@/styles/media' as *;
.map-tool.draw-polygon {
    right: 10px;
    top: 10px;
    position: absolute;
    color: #505050;
    font-size: 16px;
    box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.2);
    cursor: pointer;
    .btn-lofty {
        width: 30px;
        height: 30px;
        line-height: 30px;
        text-align: center;
        display: block;
        font-size: 16px;
        color: #505050;
        background-color: #fff;
        border-radius: 3px;
        position: relative;
        .tip-text {
            display: none;
            position: absolute;
            right: calc(100% + 10px);
            top: 50%;
            transform: translateY(-50%);
            height: 30px;
            width: 80px;
            font-size: 14px;
            text-align: center;
            line-height: 30px;
            color: #000000;
            background: #fefefe;
            box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.2);
            border-radius: 3px;
        }
        &:hover {
            .tip-text {
                display: block;
            }
        }
    }

    .draw-tip{
      width: auto;
      white-space: nowrap;
      position: absolute;
      display: flex;
      justify-content: space-between;
      right: 50px;
      top: 0px;
      height: 30px;
      background-color: rgba(32, 36, 55, 0.95);
      box-shadow: 0 4px 8px 0 rgba(0, 10, 30, 0.2);
      border-radius: 5px;
      color: white;
      line-height: 30px;
      padding: 0 30px;
      box-sizing: border-box;
      z-index: 1;
      font-size: 14px;
      p{
        line-height: 30px !important;
        padding: 0 10px;
        margin: 0;
      
      }
      .cancel{
          margin-left: 30px;
          text-decoration: underline;
          cursor: pointer;
        }
      &:after {
          content: ' ';
          position: absolute;
          right: -4px;
          top: calc(50% - 5px);
          width: 0;
          height: 0;
          border-top: 5px solid transparent;
          border-left: 5px solid rgba(32, 36, 55, 0.95);
          border-bottom: 5px solid transparent;
      }
    }
    
}
</style>
