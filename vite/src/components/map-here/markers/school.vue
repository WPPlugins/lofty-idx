<template>
<Teleport v-if="parentDom" :to="parentDom">
    <div
        class="marker-school map-marker"
        :class="{ active: active === fmLatlng }"
        @mouseenter="onMouseEnter"
        @mouseleave="onMouseLeave"
        @touchstart="touchstart"
    >
        <i class="lofty_iconfont icon-school2"></i>
        <div
            ref="pop"
            class="marker-pop"
            :class="{ bottom: popBottom }"
            :style="popStyle"
        >
            <span ref="pointer" class="pointer" :style="pointerStyle"></span>
            <ul class="school-list"  v-out-side-click="outClick">
                <li>
                    <div class="info">
                        <div class="left">
                            <p class="name">{{ data.name }}</p>
                            <span class="tip"
                                >{{ data.type }} · {{ data.gradeRange }}</span
                            >
                        </div>
                        <div class="right">
                            <div
                                :class="{
                                    rating: true,
                                    high: data.gsRating > 9,
                                    middle:
                                        data.gsRating >= 6 && data.gsRating <= 9
                                }"
                            >
                                {{ data.gsRating }}
                            </div>
                            <span class="tip">Out of 10</span>
                        </div>
                    </div>
                    <div
                        class="link lofty-link"
                        @click="pushLocation"
                        >View Homes in This School Area</div
                    >
                </li>
            </ul>
        </div>
    </div>
</Teleport>
</template>

<script>
import Marker from './marker';
import outSideClick from "@/common/directive/outsideclick.js";

export default {
    emits: ['update:active'],
    mixins: [Marker],
    inject: ['store'],
    directives: {
      outSideClick
    },
    data() {
      return {
        type: 'school'
      };
    },
    methods: {
        pushLocation() {
            const { location } = this.store.condition
            this.store.removeMapTag()
            // keywordType: hjElementarySchool, hjHighSchool, hjMiddleSchool
            const { keywordType, label } = this.data;
            if (!location[keywordType]) {
              location[keywordType] = [label]
            } else if (location[keywordType].includes(label) === -1) {
              location[keywordType].push(label)
            }
        },
        touchstart(e) {
          if(!this.active) {
            e.preventDefault();
          }
          this.onClick();
        },
        outClick() {
            if(this.active) {
              this.$emit('update:active', '')
            }
        }
    }
};
</script>
