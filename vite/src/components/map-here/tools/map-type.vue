<template>
   <div v-if="isMobile" @click="handler" :class="['lofty_iconfont', icon]" style="right: 20px;bottom: 60px"></div>
    <div v-else @click="handler" :class="['map-type', status]" style="left: 20px;bottom: 20px;">
          <span class="lofty_iconfont lofty-icon-resize"></span>
          <img :src="iconImg" alt=""/>
          <p>{{ text }}</p>
    </div>
</template>
<script>
import hybridImage from '@/static/hybrid.jpeg'
import roadImage from '@/static/roadmap.jpg'

export default {
    props: {
      map: Object,
      mapConfig: Object
    },
    inject: ['isMobile'],
    data() {
        return {
            status: 'hybrid'
        };
    },
    computed: {
        icon() {
            return this.status === 'hybrid' ? 'lofty-icon-satellite' : 'lofty-icon-hybrid';
        },
        iconImg() {
            return this.status === 'hybrid' ? hybridImage : roadImage;
        },
        text() {
            return this.status === 'hybrid' ? 'Satellite' : 'Map';
        }
    },
    methods: {
        handler() {
          this.status = this.status === 'hybrid' ? 'roadmap' : 'hybrid';
          const layer = this.status === 'hybrid' ? this.mapConfig.streetLayer: this.mapConfig.satelliteLayer
          layer.setMin(this.mapConfig.minZoom);
          layer.setMax(this.mapConfig.maxZoom);
          this.map.setBaseLayer(layer);
        }
    }
};
</script>
<style lang="scss">
.map-type {
    transition: ease all 0.2s;
    box-shadow: 0 2px 6px 0 rgba(0, 0, 0, 0.2);
    .lofty_iconfont {
        transition: ease all 0s;
        transition-delay: 0.2s;
        position: absolute;
        left: 0;
        bottom: 0;
        height: 40px;
        width: 40px;
        text-align: center;
        &::before {
            font-size: 16px;
            line-height: 40px;
            color: #fff;
            text-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        }
    }
    img {
        width: 40px;
        height: 40px;
        vertical-align: middle;
        transition: ease all 0.2s;
    }
    p {
        position: absolute;
        left: 0;
        right: 0;
        top: 0;
        bottom: 0;
        color: #fff;
        font-size: 14px;
        text-align: center;
        transition: ease all 0s;
        transition-delay: 0.2s;
        display: none;
        background-color: rgba(0, 0, 0, 0.2);
        font-family: var(--font-medium);
    }
    &:hover {
        .lofty_iconfont {
            display: none;
        }
        img {
            width: 80px;
            height: 80px;
        }
        p {
            display: block;
            line-height: 80px;
        }
    }
    &.roadmap {
        p,
        .lofty_iconfont::before {
            color: #202437;
        }
        p {
            background-color: transparent;
        }
    }
    @media (max-width: 600px) {
        img {
            width: 80px;
            height: 30px;
        }
        p {
            display: block;
            line-height: 30px;
        }
        &:hover {
            img {
                width: 80px;
                height: 30px;
            }
            p {
                line-height: 30px;
            }
        }
    }
}
</style>
