<template>
    <i class="lofty_iconfont fullscreen-tool"
      :class="fullscreen ? 'lofty-icon-exit-fullscreen' : 'lofty-icon-a-fullscreen'"
       @click="handler"></i>
</template>
<script>
export default {
    props: {
      map: Object,
    },
    data() {
        return {
            fullscreen: false
        };
    },
    methods: {
        handler() {
            if (this.fullscreen) {
               this.exitFullscreen()
            } else {
                this.fullScreen(this.map.getElement().parentElement.parentElement);
            }
            this.fullscreen = !this.fullscreen
        },
        fullScreen(element) {
          if (element.requestFullscreen) {
            element.requestFullscreen();
          } else if (element.msRequestFullscreen) {
            element.msRequestFullscreen();
          } else if (element.mozRequestFullScreen) {
            element.mozRequestFullScreen();
          } else if (element.webkitRequestFullscreen) {
            element.webkitRequestFullscreen();
          }
        },
        exitFullscreen() {
          if (document.exitFullscreen) {
            document.exitFullscreen();
          } else if (document.msExitFullscreen) {
            document.msExitFullscreen();
          } else if (document.mozCancelFullScreen) {
            document.mozCancelFullScreen();
          } else if (document.webkitExitFullscreen) {
            document.webkitExitFullscreen();
          }
        }
    }
};
</script>
<style lang="scss">
.fullscreen-tool {
  background-color: #fff;
  width: 30px;
  height: 30px;
  line-height: 30px;
  text-align: center;
  color: #111;
  right: 20px;
  top: 20px;
}
</style>
