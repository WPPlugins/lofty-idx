<template>
    <div v-show="!isMobile" class="zoom standard">
        <span :class="['zoom-in', { disabled: inDisabled }]" @click="zoomIn">
            <span class="tip">Zoom In</span>
        </span>
        <span :class="['zoom-out', { disabled: outDisabled }]" @click="zoomOut">
            <span class="tip">Zoom Out</span>
        </span>
    </div>
</template>
<script>
export default {
    props: {
      map: Object,
      mapConfig: Object
    },
    inject: ['store', 'isMobile'],
    data() {
        return {
            inDisabled: false,
            outDisabled: false
        };
    },
    mounted() {
      let zoomChange = () => {
        const zoom = this.map.getZoom()
        this.outDisabled = zoom <= this.mapConfig.minZoom;
        this.inDisabled = zoom >= this.mapConfig.maxZoom;
      };
      this.map.addEventListener('mapviewchangeend', zoomChange);
    },
    methods: {
        zoomIn() {
          let zoom = Math.round(this.map.getZoom());
          if (zoom < this.mapConfig.maxZoom) {
            this.map.setZoom(zoom + 1, true);
          }
        },
        zoomOut() {
          let zoom = Math.round(this.map.getZoom());
          if (zoom > this.mapConfig.minZoom) {
            this.map.setZoom(zoom - 1, true);
          }
        }
    }
};
</script>
<style lang="scss">
.zoom.standard {
    width: 30px;
    height: 60px;
    right: 20px;
    bottom: 70px;
    .zoom-out,
    .zoom-in {
        display: block;
        width: 100%;
        height: 50%;
        position: relative;
        background: #fff;
        border-radius: 3px;
        &:after {
            position: absolute;
            background-color: #191919;
            content: '';
            width: 14px;
            height: 2px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
        &:hover .tip {
            display: block;
        }
    }
    .zoom-in {
        border-bottom-left-radius: 0;
        border-bottom-right-radius: 0;
        &:before {
            position: absolute;
            background-color: #191919;
            content: '';
            width: 2px;
            height: 14px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
        &.disabled:after,
        &.disabled:before {
            opacity: 0.4;
        }
        &.disabled {
          cursor: not-allowed;
        }
    }
    .zoom-out {
        border-top-left-radius: 0;
        border-top-right-radius: 0;
        &:before {
            position: absolute;
            content: '';
            left: 50%;
            top: 0;
            width: 30px;
            height: 1px;
            background-image: linear-gradient(
                to left,
                #ffffff,
                #dadce2,
                #ffffff
            );
            transform: translateX(-50%);
        }
        &.disabled:after {
            opacity: 0.4;
        }
        &.disabled {
          cursor: not-allowed;
        }
    }
}
</style>
