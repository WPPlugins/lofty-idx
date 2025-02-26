<template>
    <div class="select-wrapper" v-out-side-click="()=>{showList = false}">
        <div ref="switch">
            <span class="label-txt">{{ value.label }}</span>
            <span
                class="lofty_iconfont lofty-icon-arrow-down"
                :class="{ up: showList }"
            ></span>
        </div>
        <div
            v-show="showList"
            class="data-list"
            id="select-radius-list"
            @wheel.stop="() => {}"
            @drag.stop="() => {}"
            @touchmove.stop="() => {}"
            @touchstart.stop="() => {}"
            @touchend.stop="() => {}"
        >
            <ul>
                <li
                    v-for="(item, index) in dataList"
                    :key="index"
                    @click="changeSelect(item)"
                >
                    {{ item.label }}
                </li>
            </ul>
        </div>
    </div>
</template>
<script>
import outSideClick from "@/common/directive/outsideclick.js";
export default {
    name: 'Select',
    inject: ["isMobile"],
    directives: {
      outSideClick
    },
    props: {
        value: {
            default: () => ({ label: '1 Miles', value: 1 })
        },
        dataList: {
            type: Array,
            default: () => []
        }
    },
    data() {
        return {
            showList: false
        };
    },
    methods: {
        changeSelect(item) {
            this.$emit('change', item);
            this.showList = false;
        },
        switchDataList() {
            this.showList = !this.showList;
            this.$emit('closeSuggestion');
        },
        closeDataList() {
            this.showList = false;
        }
    },
    mounted() {
        if (this.isMobile) {
            this.$refs.switch.addEventListener('touchend', this.switchDataList);
            window.addEventListener('resize', this.closeDataList);
        } else {
            this.$refs.switch.addEventListener('click', this.switchDataList);
        }
    },
    beforeDestroy() {
        this.isMobile &&
            window.removeEventListener('resize', this.closeDataList);
    }
};
</script>
<style lang="scss">
.select-wrapper {
    background: #ffffff;
    border: 1px solid #c6c8d1;
    padding: 6px;
    display: inline-block;
    position: relative;
    cursor: pointer;
    .label-txt {
        font-size: 14px;
        color: #515666;
    }
    .lofty_iconfont {
        font-size: 14px;
        float: right;
        &.up {
            transform: rotate(180deg);
        }
    }
    .data-list {
        background: #ffffff;
        border: 1px solid #c6c8d1;
        border-radius: 4px;
        padding: 8px 0;
        margin-top: 8px;
        position: absolute;
        width: 100%;
        left: 0;
        top: 100%;
        z-index: var(--level-high, 500);
        max-height: 200px;
        overflow-y: auto;
        ul {
            li {
                font-size: 14px;
                line-height: 32px;
                color: #515666;
                padding-left: 15px;
                cursor: pointer;
                white-space: nowrap;
                text-overflow: ellipsis;
                overflow: hidden;
                &:hover {
                    background: #f6f7fb;
                }
            }
        }
    }
}
</style>
