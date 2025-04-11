import Latlng from '../js/latlng';
import mapUtil from '../js/mapUtil';
import util from '@/util';
import numberFormat, { formatNumberForFixed } from '@/common/format/number-format';
import { toRaw } from "vue";

export default {
    emits: ['markerReady', 'update:active'],
    props: {
        data: {
            type: Object,
            default: () => ({})
        },
        events: {
            type: Object,
            default: () => ({})
        },
        active: {
            type: String,
            default: ''
        },
        map: Object
    },
    data() {
        return {
            popStyle: {},
            pointerStyle: {},
            popBottom: false,
            parentDom: null,
            zIndex: 1
        };
    },
    inject: ['mapbox', 'isMobile'],
    computed: {
        lat() {
            return Latlng.getLatitude(this.data);
        },
        lng() {
            return Latlng.getLongitude(this.data);
        },
        fmLatlng() {
            return Latlng.format(this.data);
        },

        showPlus({ data }) {
            return data?.items?.length > 1;
        },
        keepFixed({ data }) {
            let fixedNum = 0;
            let priceFormat = numberFormat(data.price, true, 0);
            if (priceFormat.indexOf('M') > -1) {
                fixedNum = 1;
            }
            return fixedNum;
        },
        showPrice({ data, keepFixed, showPlus }) {
            if (showPlus) {
                return formatNumberForFixed(data.price, true, keepFixed) + '+';
            } else {
                return numberFormat(data.price, true, keepFixed);
            }
        }
    },
    watch: {
        active(value) {
            const parentEl = this.$el && this.$el.parentNode;
            if (parentEl && parentEl.classList.contains('marker-dom')) {
                parentEl.classList[value === this.fmLatlng ? 'add' : 'remove'](
                    'active'
                );
            }
            value === this.fmLatlng &&
            this.$nextTick(() => {
                this.onActive();
            });
        }
    },
    mounted() {
        if(this.lat && this.lng) {
            this.mapMarker = new Marker({
                    map: this.map,
                    lat: this.lat,
                    lng: this.lng,
                    marker: this,
                    onready: () => {
                        this.$emit('markerReady');
                    },
                    markerClassName: this.markerClassName || ''
                },
            )
        }
        const $pop = this.$refs.pop;
        if ($pop) {
            const wheelFn = function (evt) {
                evt.stopPropagation();
            };
            $pop.addEventListener('mousewheel', wheelFn, {
                passive: false
            });
            $pop.addEventListener('DOMMouseScroll', wheelFn, false);
            $pop.addEventListener('wheel', wheelFn, false);
        }
    },
    unmounted() {
        this.mapMarker && this.mapMarker.destroy && this.mapMarker.destroy();
    },
    methods: {
        onActive() {
            if (!this.lat || !this.lng) return;
            const popStyle = {};
            const pointerStyle = {};
            const $pop = this.$refs.pop;
            const $pointer = this.$refs.popinter;
            const mapBounds = mapUtil.getBounds(this.map);
            if (!mapUtil.pointInbound(+this.lng, +this.lat, mapBounds)) {
                popStyle.left = '';
                pointerStyle.left = '';
                this.map.setCenter({
                    lat: +this.lat,
                    lng: +this.lng
                });
                this.popStyle = popStyle;
                this.pointerStyle = pointerStyle;
                return;
            }
            const mapbox = this.mapbox
            const mapWidth = (mapbox && mapbox.offsetWidth) || 0;
            const mapHeight = (mapbox && mapbox.offsetHeight) || 0;
            const xRatio = (mapBounds[1] - mapBounds[0]) / mapWidth;
            const yRatio = (mapBounds[3] - mapBounds[2]) / mapHeight;
            const pos = {
                top: -Math.round((+this.lat - mapBounds[3]) / yRatio),
                left: Math.round((+this.lng - mapBounds[0]) / xRatio),
                bottom: Math.round((+this.lat - mapBounds[2]) / yRatio),
                right: -Math.round((+this.lng - mapBounds[1]) / xRatio)
            };
            if ($pop && $pop.offsetWidth > mapWidth - 30) {
                popStyle.whiteSpace = 'normal';
                popStyle.maxWidth = mapWidth - 30 + 'px';
                popStyle.width = 'max-content';
            }
            const width = ($pop && $pop.offsetWidth / 2) || 0;
            const height = ($pop && $pop.offsetHeight) || 0;
            const ctWidth = 25; // 点位宽度的一半
            const ctHeight = 15; // 点位高度的一半
            const popHeight = height + ctHeight + 10;
            if (pos.top < popHeight) {
                if (pos.bottom < popHeight) {
                    const currentCenterPoint = this.map.getCenter();
                    let lat = 0;
                    if (pos.top > pos.bottom) {
                        lat = popHeight - pos.top;
                        this.popBottom = false;
                    } else {
                        lat = pos.bottom - popHeight;
                        this.popBottom = true;
                    }
                    //  there is a problem here
                    this.map.setCenter({
                        lat: currentCenterPoint.lat + lat * yRatio,
                        lng: currentCenterPoint.lng
                    });
                } else {
                    this.popBottom = true;
                }
            } else {
                this.popBottom = false;
            }
            let left = '';
            if (width > pos.left) {
                left = ctWidth + width - pos.left + 10 + 'px';
            } else if (width > pos.right) {
                left = ctWidth + pos.right - width - 10 + 'px';
            }
            popStyle.left = left;

            if ($pointer) {
                if (left === '') {
                    pointerStyle.left = '';
                } else {
                    const minLeft = $pointer.offsetWidth / 2 + 2;
                    pointerStyle.left =
                        Math.min(
                            width * 2 - minLeft,
                            Math.max(minLeft, width + ctWidth - left)
                        ) + 'px';
                }
            }
            this.popStyle = popStyle;
            this.pointerStyle = pointerStyle;
        },
        onMouseEnter() {
            this.$emit('update:active', this.fmLatlng);
            const mouseEnterEvent = this.events && this.events.mouseEnter;
            mouseEnterEvent && mouseEnterEvent.call(this, this.data);
            const parentNode = this.$refs?.marker?.parentNode;
            if (this.$refs.marker && parentNode) {
                this.zIndex = parentNode.style.zIndex;
                parentNode.style.zIndex = 999;
            }
        },
        onMouseLeave() {
            this.$emit('update:active', '');
            const mouseLeaveEvent = this.events && this.events.mouseLeave;
            mouseLeaveEvent && mouseLeaveEvent.call(this, this.data);
            const parentNode = this.$refs?.marker?.parentNode;
            if (this.$refs.marker && parentNode) {
                parentNode.style.zIndex = this.zIndex;
            }
        },
        onClick() {
            this.$emit('update:active', this.fmLatlng);
            const clickEvent = this.events && this.events.click;
            clickEvent && clickEvent.call(this, this.data);
        },
        getData(isOrigin) {
            if (isOrigin) {
                return this.data.originData;
            } else {
                return this.data;
            }
        }
    }
};

/**
 *  Map custom logo base class ， All map listings ， school logo ， business logo ， positioning mark ， Aggregate IDs need to inherit from this class
 */
class Marker {
    constructor({map, lat, lng, marker, onready,markerClassName = ''}) {
        this.map = map;
        this.lat = lat;
        this.lng = lng;
        this.marker = marker;
        this.onready = onready;
        this.markerClassName = markerClassName
        this.draw();
    }

    draw() {
        if (this.marker) {
            let domEle = document.createElement('div');
            domEle.className = 'marker-dom needsclick';
            this.markerClassName && domEle.classList.add(this.markerClassName)
            if (this.marker.className) {
                domEle.classList.add(this.marker.className);
            }
            let domIcon = new window.H.map.DomIcon(domEle, {
                onAttach: clonedElement => {
                    if (this.marker) {
                        this.marker.parentDom = clonedElement;
                        util.call(this.onready);
                    }
                }
            });

            this.domMarker = new window.H.map.DomMarker(
                { lat: this.lat, lng: this.lng },
                {
                    icon: domIcon
                }
            );
            this.map.addObject(this.domMarker);
        }
    }

    destroy() {
        if (!this.map) return;
        const objects = this.map.getObjects();
        const findMarker = objects.find(t => toRaw(t) === this.domMarker || t === this.domMarker)
        if (findMarker) {
            this.map.removeObject(findMarker);
        }
        this.domMarker = null;
        this.map = null;
        this.lat = null;
        this.lng = null;
        this.marker.parentDom = null;
    }
}
