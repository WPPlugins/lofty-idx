<template>
  <div v-out-click="outClick" class="lofty-dropdown">
    <div @click="toggle" class="w-100 trigger">
      <slot></slot>
      <i v-if="!hideArrow" :class="['lofty_iconfont', icon, {reverse: show}]"></i>
    </div>
    <div v-show="show" ref="menu"
         :class="['menu', menuClass, {'w-100': fitWidth}]"
          @click="clickMenu" :style="finalStyle">
      <slot name="menu"></slot>
    </div>
  </div>
</template>
<script setup>
import directive from "@/common/directive/outsideclick.js";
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
    default: 'icon-arrow_08_down'
  },
  borderHoverColor: {
    type: String,
    default: '#111'
  },
  borderRadius: {
    type: String,
    default: '0'
  }
})
const menu = useTemplateRef('menu')
const finalStyle = reactive({
  left: `${Number(props.left)}px`,
  top: `${Number(props.top)}px`,
  right: `${Number(props.right)}px`,
  ...props.menuStyle
})
function updateMenuStyle() {
  const rect = menu.value.getBoundingClientRect();
  if(rect.left + rect.width > window.innerWidth) {  // 右边超出了窗口，需要修正
    finalStyle.right = '0px'
    delete finalStyle.left
    menu.value.style.left = ''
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
function outClick() {
  show.value = false
  emits('toggle', false)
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
function open(opened=true){
  show.value = !!opened;
  emits('toggle', !!opened)
}

defineExpose({
  open
})

const vOutClick = directive
</script>

<style scoped lang="scss">
@use "@/styles/common/variables" as *;

.lofty-dropdown {
  display: flex;
  align-items: center;
  position: relative;
  border-radius: v-bind(borderRadius);
  border-color: $gray-600;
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
  .menu {
    padding: 10px;
    box-sizing: border-box;
    box-shadow: 0 4px 30px 0 rgba(0, 0, 0, 0.102);
    border-radius: 0;
    z-index: 10030;
    background: #fff;
    position: absolute;
    top: calc(100% + 10px);
  }
  .lofty_iconfont {
    float: right;
    font-size: 10px;
    font-weight: bold;
    color: $gray-900;
  }
}
</style>