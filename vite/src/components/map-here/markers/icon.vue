<template>
    <Teleport v-if="parentDom" :to="parentDom">
        <div
            class="marker-icon map-marker"
            :class="[ { active: active === fmLatlng }, data.type]"
            @mouseenter="onMouseEnter"
            @mouseleave="onMouseLeave"
            @click="onClick"
            v-bind="$attrs"
        >
            <i v-if="data.icon" :class="['lofty_iconfont', data.icon]" :style="{color: data.iconColor}"></i>
            <slot></slot>
            <div
                ref="pop"
                class="marker-pop"
                :class="{ bottom: popBottom }"
                :style="popStyle">
                <span class="pointer" :style="pointerStyle"></span>
                <p> {{ data.name }}</p>
            </div>
        </div>
    </Teleport>
</template>
<script>
import Marker from './marker';
export default {
    mixins: [Marker],
    data () {
        return {
            type: 'icon'
        };
    }
};
</script>
