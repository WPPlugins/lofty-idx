<template>
  <div class="market-report-three-data">
    <div class="lofty-three-card-wrap">
      <div class="card" v-for="(card, key) in data" :class="{active: activeKey === key || isMobile}" @click="changeCard(key)">
        <div class="title">{{ card.title }}</div>
        <div class="value">
          {{ card.value || '--'}}
          <span :class="['rate-number', card.trend]">
            <i v-if="card.trend==='up'" class='lofty_iconfont lofty-icon-arrow_03_up'></i>
            <i v-else-if="card.trend==='down'" class='lofty_iconfont lofty-icon-arrow_04_down'></i>
            {{ card.rate }}
          </span>
        </div>
        <div class="desc">{{ card.desc }}</div>
        <e-chart v-if="isMobile" :option="optionMap[key]" :key="chartKey" class="chart-wrap-mobile"/>
      </div>
    </div>
    <e-chart v-if="!isMobile" :option="option" :key="chartKey" class="chart-wrap-pc" style="height: calc(100vh - 300px)"/>
  </div>
</template>

<script setup>
import http from '@/api';
import { cloneDeep } from 'lodash-es';
import eChart from "@/components/echart/index.vue";
import { isMobile } from "@/util/index.js";
import { optionConfig } from './config.js'
import store from "./store.js";
import numberFormat from '@/common/format/number-format.js'
const { id } = defineProps({ id: String });
const data = reactive({
  price: {
    title: 'Median List Price',
    value: null,
    rate: '',
    trend: '',
    desc: 'The past 30 days -over- the previous 30 days'
  },
  day: {
    title: 'Median Days on Market',
    value: null,
    rate: '',
    trend: '',
    desc: 'The past 30 days -over- the previous 30 days'
  },
  inventory: {
    title: 'Inventory',
    value: null,
    rate: '',
    trend: '',
    desc: 'The past 30 days -over- the previous 30 days'
  }
})
const chartKey = ref(1)
const activeKey = ref('price')
const optionMap = cloneDeep(optionConfig)
const option = ref(optionMap.price)
function changeCard(key) {
  if(!isMobile && activeKey.value !== key) {
    activeKey.value = key
    option.value = optionMap[key]
  }
}

const { config } = store[id];
const params = {
  filterName: config.value.featureListingName
}
getCardData();
getChartData();
async function getCardData() {
  const res = await http.get('market-report/statsInLastSixtyDays', { data: params })
  const { last_30_days, month_over_month } = res.data
  data.price.value = numberFormat(last_30_days.median_list_price, false, 0, '$')
  data.price.rate = month_over_month.median_list_price
  data.price.trend = month_over_month.median_list_price_trend
  data.day.value = numberFormat(last_30_days.median_days_on_market)
  data.day.rate = month_over_month.median_days_on_market
  data.day.trend = month_over_month.median_days_on_market_trend
  data.inventory.value = numberFormat(last_30_days.list_inventory + '')
  data.inventory.rate = month_over_month.list_inventory
  data.inventory.trend = month_over_month.list_inventory_trend
}
async function getChartData() {
  const res = await http.get('market-report/statsInLastSixMonths', { data: params })
  const xData = []
  for (let month in res.data) {
    const value = res.data[month]
    const monthShortName = (new Date(`${month}-01`)).toLocaleString("en-US", { month: "short" });
    xData.push(monthShortName)
    optionMap.price.series[0].data.push(+value.median_list_price || 0)
    optionMap.price.series[1].data.push(+value.median_sale_price || 0)
    optionMap.day.series[0].data.push(+value.median_days_on_market || 0)
    optionMap.inventory.series[0].data.push(value.list_inventory || 0)
    optionMap.inventory.series[1].data.push(value.sold_inventory || 0)
  }
  optionMap.price.xAxis.data = xData
  optionMap.day.xAxis.data = xData
  optionMap.inventory.xAxis.data = xData
  chartKey.value = Date.now()
}
</script>
<style lang="scss">
.lofty-three-card-wrap {
  display: flex;
  gap: 5px;
  position: relative;
  z-index: 100;
  @include media-600 {
    flex-wrap: wrap;
  }
  .card {
    cursor: pointer;
    width: 30%;
    height: 220px;
    flex-grow: 1;
    background: linear-gradient(180deg, rgba(218, 218, 218, 0.5) 0%, rgba(218, 218, 218, 0.2) 100%);
    border: solid 1px transparent;
    border-radius: 5px 5px 0 0;
    padding: 40px 10px 60px 40px;
    @include media-600 {
      width: 100%;
      height: fit-content;
      padding: 20px 16px 0 16px;
    }
    .title {
      font-size: 18px;
      font-weight: 700;
      color: #191919;
      line-height: 20px;
      font-family: var(--lofty-font-bold);
      @include media-600 {
        font-size: 14px;
      }
    }
    .value {
      margin-top: 26px;
      font-size: 48px;
      line-height: 60px;
      font-weight: 400;
      color: #191919;
      font-family: var(--lofty-font-regular);
      @include media-600 {
        font-size: 34px;
        margin-top: 0;
        line-height: 50px;
      }
      .rate-number {
        font-size: 16px;
        font-family: var(--lofty-font-medium);
        margin-left: 20px;
        @include media-600 {
          font-size: 14px;
          margin-left: 10px;
        }
        i.lofty_iconfont {
          font-size: 12px;
        }
      }
      .up {
        color: #20C472;
      }
      .down {
        color: #F0454C;
      }
    }
    .desc {
      color: #A8A8A8;
      font-size: 14px;
      margin-top: 10px;
      @include media-600 {
        margin-top: 0;
        font-size: 12px;
      }
    }
  }
  .card.active {
    background: #fff;
    border-color: #DADADA;
    position: relative;
    top: 1px;
    border-bottom-color: #fff;
    @include media-600 {
      border-bottom-color: #DADADA;
      margin-bottom: 16px;
      border-radius: 5px;
    }
  }
}
.chart-wrap-pc {
  width: 100%;
  border: solid 1px #DADADA;
  border-radius: 0 0 5px 5px;
}
.chart-wrap-mobile {
  margin-top: 20px;
  width: 100%;
  height: 350px;
}
</style>