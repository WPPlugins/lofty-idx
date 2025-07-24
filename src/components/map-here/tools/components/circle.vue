<template>
    <Teleport v-if="parentDom" :to="parentDom">
        <div
            class="radius-center"
            @click="onOpen"
            @touch="onOpen"
            id="open_radius_search_form"
            v-bind="$attrs"
        >
            <radius-option
                :showRadiusOption="showRadiusOption"
                :map="map"
                :radius="radius"
                :clearKey="clearKey"
                @submit="updateCircle"
                @onClose="onClose"
            />
        </div>
    </Teleport>
</template>
<script>
import marker from '../../markers/marker';
import radiusOption from './radius-option.vue';
const MILES_TO_METER = 1609.344; // Converting multiples from meters to miles
export default {
    mixins: [marker],
    inject: ["isMobile"],
    props: {
        radius: {
            type: Number,
            default: 1
        },
        clearKey: {
            type: Number,
            default: 1
        }
    },
    components: { radiusOption },
    data () {
        return {
            showRadiusOption: false,
            className: 'search-radius' // to parent dom Add to class name
        };
    },
    methods: {
        async initCircle() {
            if (this.circle) {
                this.map.removeObject(this.circle);
            }
            this.circle = new window.H.map.Circle(
                this.data,
                this.radius * MILES_TO_METER,
                {
                    style: {
                        strokeColor: getComputedStyle(document.documentElement).getPropertyValue('--lofty-map-polygon-borderColor') || 'rgb(25, 25, 25)', // Color of the perimeter
                        lineWidth: 2,
                        fillColor: getComputedStyle(document.documentElement).getPropertyValue('--lofty-map-polygon-bgColor') || 'rgba(25, 25, 25, 0.2)' // Color of the circle
                    }
                }
            );
            this.circle.addEventListener('tap', () => {
                this.showRadiusOption = true;
            });
            this.circle.addEventListener('pointerenter', () => {
                document.body.style.cursor = 'pointer';
            });
            this.circle.addEventListener('pointerleave', () => {
                document.body.style.cursor = 'default';
            });
            this.map.addObject(this.circle);
            this.updateRadiusOption();
            
        },
        updateRadiusOption() {
            if(this.map && this.circle){
                // 获取当前zoom，限制变化幅度
                const currentZoom = this.map.getZoom();
                const bounds = this.circle.getBoundingBox();
                
                // 先不使用动画计算合适的zoom
                this.map.getViewModel().setLookAtData({ bounds }, false);
                const calculatedZoom = this.map.getZoom();
                
                // 限制zoom变化幅度，最大允许变化3级
                const maxZoomChange = 3;
                const minZoom = Math.max(currentZoom - maxZoomChange, 4);
                const maxZoom = Math.min(currentZoom + maxZoomChange, 20);
                const finalZoom = Math.max(minZoom, Math.min(calculatedZoom, maxZoom));
                
                this.map.getViewModel().setLookAtData({
                    bounds,
                    zoom: finalZoom
                }, true);
            }
        },
        updateCircle(data) {
          const params = {
            location: data.location || this.data,
            radius: data.radius || this.radius
          }
          this.$emit('updateCircle', params);
        },
        onOpen() {
            this.showRadiusOption = true;
        },
        onClose() {
            this.showRadiusOption = false;
        }
    },
    mounted() {
        this.showRadiusOption = true;
        this.initCircle();
    },
    unmounted() {
        if (this.circle) {
            this.map.removeObject(this.circle);
        }
    }
};
</script>
<style lang="scss">
.radius-center {
    background-color: #2492fc;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    position: absolute;
    transform: translate(-50%, -50%);
    cursor: pointer;
    .radius-search {
        position: absolute;
        left: 3px;
        top: -10px;
    }
}
</style>
