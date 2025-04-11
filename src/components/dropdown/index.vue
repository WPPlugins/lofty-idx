<template>
  <div v-out-click="outClick" @mouseleave="mouseleave" class="lofty-dropdown">
    <div
        @click="toggle"
        @mouseenter="mouseenter"
        class="w-100 trigger">
      <slot></slot>
      <i v-if="!hideArrow" :class="['lofty_iconfont', 'float-right', icon, {reverse: show}]"></i>
    </div>
    <div v-show="show" ref="menu"
         @mouseenter="mouseenter"
         :class="['lofty-menu', menuClass, {'w-100': fitWidth, isOpen: show, 'lofty-menu-fixed': mobileFix}]"
          @click="clickMenu" :style="finalStyle">
      <slot name="menu"></slot>
    </div>
  </div>
</template>
<script setup>
import directive from "@/common/directive/outsideclick.js";
import { isMobile } from "@/util";
const show = ref(false);
const emits = defineEmits(["toggle"]);
const props = defineProps({
  top: [Number, String],
  left: [Number, String],
  right: [Number, String],
  fitWidth: {
    type: Boolean,
    default: true
  },
  clickMenuClose: {
    type: Boolean,
    default: true
  },
  hideArrow: {
    type: Boolean,
    default: false
  },
  mobileFix: {
    type: Boolean,
    default: false
  },
  menuClass: {
    type: String,
    default: ''
  },
  menuStyle: {
    type: Object,
    default: ()=> ({})
  },
  icon: {
    type: String,
    default: 'lofty-icon-arrow_08_down'
  },
  borderHoverColor: {
    type: String,
    default: '#111'
  },
  borderRadius: {
    type: String,
    default: '0'
  },
  trigger: {
    type: String,
    default: 'click'
  }
})
const menu = useTemplateRef('menu')
const finalStyle = reactive({
  left: `${Number(props.left)}px`,
  top: props.top?`${Number(props.top)}px` : 'calc(100% + 10px)',
  right: `${Number(props.right)}px`,
  ...props.menuStyle
})
function updateMenuStyle() {
  const rect = menu.value.getBoundingClientRect();
  if((rect.left + rect.width) > window.innerWidth) {  // 右边超出了窗口，需要修正,往左边去
    finalStyle.right = '0px'
    finalStyle.left = ''
  }
  if((rect.top + 150) > window.innerHeight  && !isMobile) {  // 离浏览器下边缘太近了，需要往上弹窗
    finalStyle.bottom = '30px'
    finalStyle.top = ''
  }
}
const resizeObserver = new ResizeObserver(() => {
  nextTick(()=>{
    updateMenuStyle()
  })
})
onMounted(()=>{
  resizeObserver.observe(menu.value)
})
onBeforeUnmount(()=>{
  resizeObserver.unobserve(menu.value);
})
watch(show, (newVal) => {
  if(!newVal) {
    finalStyle.bottom = '';
    finalStyle.top = props.top?`${Number(props.top)}px` : 'calc(100% + 10px)'
  }
})
function outClick() {
  show.value = false
  emits('toggle', false)
}
function mouseenter() {
  if(props.trigger === 'hover') {
    clearTimeout(timeout)
    show.value = true
    nextTick(()=>{
      updateMenuStyle()
    })
  }
}
let timeout = null
function mouseleave() {
  if(props.trigger === 'hover') {
    timeout = setTimeout(()=>{
      show.value = false
    }, 500)
  }
}
function toggle() {
  show.value = !show.value
  if(show.value) {
    nextTick(()=>{
      updateMenuStyle()
    })
  }
  emits('toggle', show.value)
}
function clickMenu() {
  if(props.clickMenuClose) {
    show.value = false
    emits('toggle', false)
  }
}
function open(opened = true){
  show.value = !!opened;
  emits('toggle', !!opened)
}

defineExpose({
  open
})

const vOutClick = directive
</script>

<style lang="scss">
@use "@/styles/common/variables" as *;

.lofty-dropdown {
  display: flex;
  align-items: center;
  position: relative;
  border-radius: v-bind(borderRadius);
  //border-color: $gray-600;
  &:hover {
    border-color: v-bind(borderHoverColor);
  }
  .reverse {
    display: inline-block;
    transform: rotate(180deg);
  }
  .trigger {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  .lofty-menu {
    padding: 10px;
    box-sizing: border-box;
    box-shadow: 0 4px 30px 0 rgba(0, 0, 0, 0.102);
    border-radius: 0;
    z-index: 10030;
    background: #fff;
    position: absolute;
    float: unset;
    height: unset;
    @include media-600 {
      min-width: 240px;
    }
  }
  .lofty-menu-fixed {
    @include media-600 {
      position: fixed !important;
      width: 100vw !important;
      bottom: 0!important;
      left: 0;
      top: unset !important;
      right: unset !important;
      transition: all 0.5s ease;
      transform: translateY(100%); /* Start from hidden position */
      &.isOpen {
        transform: translateY(0%);
      }
    }
  }
  .lofty_iconfont {
    font-size: 10px;
    font-weight: bold;
    color: $gray-900;
  }
  .float-right {
    float: right;
  }
}
</style>