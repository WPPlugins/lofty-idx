<template>
    <div class="school">
        <div
            class="school-btn"
            @click="handleClick"
            @mouseenter="handleMouseenter"
            @mouseleave="handleMouseleave"
            :class="{ unfold: isPop }"
        >
            <span class="btn-txt">School</span>
            <span class="lofty_iconfont lofty-icon-arrow-down"></span>
        </div>

        <div
            class="pop-school-search"
            v-show="isPop"
            ref="pop"
            @mouseenter="handleMouseenter"
            @mouseleave="handleMouseleave">
            <div class="switch">
                <label>
                    <input type="checkbox" name="switch" v-model="schoolChecked" @input="toggleSchool"/>
                    <span class="lofty_iconfont lofty-icon-checked" :class="{mobile: isMobile}"></span>
                    <span>Show Schools On Map</span>
                </label>
            </div>
            <div class="divider"></div>
            <div class="school">
                <label v-for="key in Object.keys(level)" :key="key">
                    <input
                        type="checkbox"
                        name="level"
                        v-model="level[key].value"
                        :value="key"
                    />
                    <span class="lofty_iconfont lofty-icon-checked" :class="{mobile: isMobile}"></span>
                    {{ key }}
                </label>
            </div>
            <div class="divider"></div>
            <p class="rating-title">GreatSchools Rating</p>
            <div class="rating">
                <div class="range">
                    <span>Low</span>
                    <div>
                        <input
                            ref="range"
                            type="range"
                            name="rating"
                            min="0"
                            max="10"
                            v-model="rating"
                            @input="updateRangeStyle"
                        />
                        <div class="bar"></div>
                    </div>
                    <span>High</span>
                </div>
                <span class="label">{{ ratingText }}</span>
            </div>
        </div>
    </div>
</template>

<script>
import { debounce } from "@/util/index.js";

export default {
    inject: ['store', 'isMobile'],
    data () {
        return {
            isPop: false,
            rating: '0',
            schoolChecked: this.store.showSchool.value,
            level: reactive({
              elementary: {
                label: 'Elementary',
                value: true
              },
              middle: {
                label: 'Middle',
                value: true
              },
              high: {
                label: 'High',
                value: true
              }
            }),
            timer: null,
        };
    },
    computed: {
        ratingText() {
            let rating = this.rating;
            return rating === '0' ? 'All' : rating + (rating === '10' ? '' : '+');
        },
        schoolData() {
              return {
                  admission: 'public,private',
                  level: Object.keys(this.level)
                      .filter(key => this.level[key].value)
                      .join(','),
                  rating: this.rating
              };
          }
    },
    watch: {
      schoolData: {
        handler: debounce(function () {
          this.searchSchool()
        }, 300)
      }
    },
    methods: {
        toggleSchool(e) {
          const val = e.target.checked
          this.store.showSchool.value = val
          if(val) {
            this.searchSchool()
          } else {
            this.store.markerData.school = []
          }
        },
        searchSchool() {
          this.store.searchSchool(this.schoolData)
        },
        // for web
        handleMouseenter(){
            if (this.isMobile) return;
            clearTimeout(this.timer);
            this.isPop = true;
        },
        handleMouseleave(){
            if (this.isMobile) return;
            this.timer = setTimeout(()=>{
                this.isPop = false;
            }, 100)
        },

        // for mobile
        handleClick(){
            if (!this.isMobile) return;
            this.isPop = !this.isPop;
        },
        updateRangeStyle() {
          const percentage = 100* (+this.rating) / 10;
          this.$refs.range.style.background = `linear-gradient(to right, #191919 ${percentage}%, rgba(218, 218, 218, 0.5) ${percentage}%)`
        }
    },
    mounted() {
      this.updateRangeStyle();
    }
};
</script>

<style lang="scss">
.map-tool.school {
    left: 20px;
    top: 20px;
    border: solid 1px transparent;
    &:hover {
      border: solid 1px #111;
    }
    .school-btn {
        padding: 11px 12px;
        text-align: center;
        display: block;
        font-size: 0;
        min-width: 96px;
        background-color: #fff;
        position: relative;
        .lofty_iconfont {
            font-size: 12px;
            margin-left: 10px;
        }
        &.unfold {
            .lofty_iconfont {
                display: inline-block;
                transform: rotate(180deg);
            }
        }
        &:after {
            content: '';
            height: 10px;
            display: block;
            top: 100%;
            position: absolute;
            background: transparent;
            width: 100%;
            left: 0;
        }
        .btn-txt {
            font-size: 14px;
        }
    }
    .pop-school-search {
        position: absolute;
        z-index: 10;
        left: 0;
        top: calc(100% + 5px);
        width: 330px;
        border-radius: 3px;
        background: #fff;
        font-size: 14px;
        padding: 26px 20px 8px;
        box-shadow: 0 2px 6px 0 rgba(0, 0, 0, 0.2);
        input[type='checkbox'] {
            display: none;
            + .lofty-icon-checked {
                position: relative;
                width: 16px;
                height: 16px;
                margin-right: 8px;
                border: solid 1px #A8A8A8;
                line-height: 15px;
                font-size: 12px;
                font-weight: bold;
                text-align: center;
                color: transparent;
                &.mobile {
                    pointer-events: none;
                }
                &::before {
                    position: absolute;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%);
                }
            }
            &:checked + .lofty-icon-checked {
                color: #111;
            }
        }
        .switch {
            margin-bottom: 15px;
            label {
                display: flex;
                align-items: center;
            }
        }
        .divider {
            height: 0;
            margin: 5px 0 16px;
            overflow: hidden;
            border-top: 1px solid rgba(218, 218, 218, 0.5);
        }
        .school {
            display: flex;
            margin: 8px 0;
            gap: 30px;
            label {
                margin-bottom: 16px;
                text-transform: capitalize;
                display: flex;
                align-items: center;
            }
        }
         .rating-title {
           color: #A8A8A8;
         }
        .rating {
            padding: 10px 0;
            display: flex;
            align-items: center;
            color: #A8A8A8;
            .range {
                overflow: hidden;
                margin-right: 14px;
                width: 100%;
                height: 36px;
                display: flex;
                align-items: center;
                > div {
                    position: relative;
                    margin: 0 10px;
                    height: 24px;
                    flex: 1;
                    input[type='range'] {
                        width: 100%;
                        margin: 0;
                        padding: 0;
                        -webkit-appearance: none;
                        appearance: none;
                        border: 0 !important;
                        outline: 0 !important;
                        box-shadow: none !important;
                        &::-webkit-slider-thumb {
                            -webkit-appearance: none;
                            height: 19px;
                            width: 19px;
                            margin-top: -8px;
                            background: #fff;
                            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.2);
                            border-radius: 50%;
                            outline: none;
                            z-index: 1;
                            position: relative;
                        }
                        &::-moz-range-thumb {
                            height: 19px;
                            width: 19px;
                            margin-top: -8px;
                            background: #fff;
                            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.2);
                            border-radius: 50%;
                            outline: none;
                            z-index: 1;
                            position: relative;
                        }
                        &::-ms-thumb {
                            height: 19px;
                            width: 19px;
                            border: none;
                            background: #fff;
                            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.2);
                            border-radius: 50%;
                            outline: none;
                            z-index: 1;
                            position: relative;
                        }
                        &::-webkit-slider-runnable-track {
                            height: 3px;
                            border-radius: 4px;
                        }
                        &::-moz-range-track {
                            height: 3px;
                            border-radius: 4px;
                        }
                        &::-ms-track {
                            height: 20px;
                            border: none;
                            color: transparent;
                            background-color: transparent;
                        }
                        &::-ms-fill-lower {
                            height: 3px;
                            background-color: #dcdcdc;
                        }
                        &::-ms-fill-upper {
                            height: 3px;
                            background-color: #dcdcdc;
                        }
                        &:focus {
                            outline: none;
                        }
                        &::-moz-focus-outer {
                            border: 0;
                        }
                    }
                    .bar {
                        display: none;
                        height: 3px;
                        width: 0;
                        position: absolute;
                        top: 10px;
                        left: 0;
                        border-radius: 2px 0 0 2px;
                        pointer-events: none;
                    }
                }
                span {
                    color: #515666;
                }
            }
            .label {
                width: 60px;
                flex-grow: 0;
                flex-shrink: 0;
                background-color: white;
                height: 30px;
                text-align: center;
                vertical-align: middle;
                line-height: 28px;
                border: 1px solid #ebecf1;
            }
        }
    }
}
</style>
