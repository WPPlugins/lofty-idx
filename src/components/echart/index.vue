<template>
  <div class="lofty-chart-container">
    <div class="lofty-charts" ref="chart"></div>

    <div class="lofty-chart-no-data" v-if="noData">
      <div class="lofty-no-listing">
        <i class="lofty_iconfont lofty-icon-activities_04"></i>
        <div class="no-listing-text">No Data</div>
      </div>
    </div>
  </div>
</template>

<script setup>
import * as echarts from 'echarts';

const {
  option
} = defineProps({ option: Object})

const noData = computed(() => {
  return option.series.every(series => series.data.every(item => item === 0))
})

const chart = useTemplateRef('chart');
let myChart = null

watch(()=>option, (newValue)=>{
  myChart && myChart.setOption(newValue, true)
}, {
  deep: true,
})

const resizeObserver = new ResizeObserver(() => {
  myChart && myChart.resize()
})

onMounted(()=> {
  myChart = echarts.init(chart.value)
  myChart.setOption(option)
  resizeObserver.observe(chart.value)
})

onBeforeUnmount(()=>{
  resizeObserver.unobserve(chart.value);
})
</script>
<style scoped lang="scss">
.lofty-chart-container {
  width: 100%;
  height: 100%;
  position: relative;
}
.lofty-charts {
  width: 100%;
  height: 100%;
}
.lofty-chart-no-data {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: #fff;
  opacity: 0.5;
}
</style>