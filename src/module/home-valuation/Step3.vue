<template>
  <div class="lofty-home-valuation-step3">
    <Loading :loading="loading"></Loading>
    <div v-show="!loading" class="home-map-container">
      <StepMap :address="address"></StepMap>
    </div>
    <div v-show="!loading" class="home-report-result">
      <div class="address-info">
        <i class="lofty_iconfont lofty-icon-location_02"></i>
        <div class="address-detail">
          <div class="street">{{ street }}</div>
          <div>{{ city }}</div>
        </div>
      </div>
      <div class="report-info">
        <CanadaValuation
          v-if="showCanadaValuation"
          :valuation="canadaValuation"
          :agentName="agent.fullName"
          :estimating="estimating"
          :estimateFailed="estimateFailed"
          :requesting="requesting"
          :requestFailed="requestFailed"
          inlineRequest
          @estimate="submitEstimate"
          @request="requestCma"
        />
        <div class="result-detail" v-else-if="step3.autoValuation">
          <div class="step3-title">{{ step3.title}}</div>
          <div class="price-result">
            <div class="house-price">
              {{ numberFormat(report.housePrice, null, 2, '$') }}
            </div>
            <Tooltip>
              <template #trigger>
                <span class="lofty_iconfont lofty-icon-help"></span>
              </template>
              <template #content>
                <span class="help-tip">
                  The estimated price is fetched from a 3rd party vendor.
                </span>
              </template>
            </Tooltip>
<!--            <div class="track" @click="track">Track This Estimate</div>-->
          </div>
          <div class="price-change">
            <div>
              <div class="label-title">Price Range:</div>
              <div class="min-max-container">
                <div class="price-wrapper">
                  <i class="lofty_iconfont lofty-icon-trend-down"></i>
                  <div class="money">{{ numberFormat(report.houseLow, null, 2, '$') }}</div>
                </div>
                <span>-</span>
                <div class="price-wrapper">
                  <i class="lofty_iconfont lofty-icon-trend-up"></i>
                  <div class="money">{{ numberFormat(report.houseHigh, null, 2, '$') }}</div>
                </div>
              </div>
            </div>
            <div class="last-30">
              <div class="label-title">Last 30-day change:</div>
              <div v-if="priceChange" class="price-trend">
                <div class="money">{{priceChange>0?'+':'-'}}{{ numberFormat(priceChange, null, 2, '$') }}</div>
                <div class="lofty_iconfont" :class="priceChange>0?'lofty-icon-arrow_03_up':'lofty-icon-arrow_04_down'"></div>
                <span :class="priceChange>0?'up':'down'">{{ priceChangePercentage }}</span>
              </div>
              <div v-else>--</div>
            </div>
          </div>
        </div>
        <div v-else class="thank-you">
          {{ step3.thankYou}}
        </div>
      </div>
      <div v-if="agent.agentId" class="agent-info">
        <img :src="agent.image" alt="">
        <div class="agent-detail">
          <div class="agent-name">{{agent.fullName}}</div>
          <a :href="`tel:${agent.phone}`" class="agent-phone">{{agent.phone}}</a>
          <a :href="`mailto:${agent.email}`" class="agent-email">{{agent.email}}</a>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import http from "@/api/index.js";
import util from "@/util/index.js";
import StepMap from './StepMap.vue';
import { getQueryParams } from '@/util';
import numberFormat from "@/common/format/number-format.js";
import Tooltip from "@/admin/ui/tooltip.vue";
import Loading from "@/components/loading/index.vue";
import CanadaValuation from "./CanadaValuation.vue";

const { step3, submitJs } = defineProps({ step3: Object, submitJs: String });
const obj = getQueryParams();
const address = ref(decodeURIComponent(obj.address || ''));
let evaluationId = obj.evaluationId || 0;
const [street, city] = [ref(''), ref('')]
getReport();
if(evaluationId === 0) {
  util.executeSubmitJS(submitJs);
}
const agent = ref({})
const report = ref({})
const priceChange = computed(()=>{
  if(+report.value.minus30Zestimate) {
    return +report.value.housePrice - (+report.value.minus30Zestimate);
  }
  return 0
})
const priceChangePercentage = computed(()=>{
  if(priceChange.value) {
    const rate = 100 * priceChange.value / (+report.value.minus30Zestimate);
    return `${rate.toFixed(2)}%`
  }
  return 0
})
const loading = ref(true)
const canadaValuation = ref(null)
const listing = ref({})
const estimating = ref(false)
const estimateFailed = ref(false)
const requesting = ref(false)
const requestFailed = ref(false)
const showCanadaValuation = computed(() => {
  const valuation = canadaValuation.value
  return !!valuation && (valuation.editable || valuation.status === 'READY')
})
async function getReport() {
  const data = {
    address: address.value,
    unit: decodeURIComponent(obj.unit || ''),
    isTimeLine: evaluationId ? '1': '0',
    useEvaluation: step3.autoValuation ? '1' : '0'
  }
  if(evaluationId) {
    data.evaluationId = evaluationId
  }
  const res = await http.get('/evaluation/report-json', { data })
  loading.value = false
  evaluationId = res.data.evaluationId
  street.value = res.data.listing.streetAddress || '-';
  city.value = res.data.listing.cityAddress;
  address.value = `${street.value}${city.value}`;
  agent.value = res.data.agentInfo
  listing.value = res.data.listing
  canadaValuation.value = res.data.canadaValuation || null
  if(res.data.hasReport) {
    report.value = res.data.report
  } else {
    step3.autoValuation = false
  }
  pushLocation()
}
async function submitEstimate(homeInfo) {
  estimating.value = true
  estimateFailed.value = false
  try {
    const res = await http.post('/evaluation/canada-estimate', { data: { evaluationId, ...homeInfo } })
    if (res.status?.code !== 0 || !res.data) {
      throw new Error('canada estimate failed')
    }
    canadaValuation.value = res.data
  } catch (e) {
    estimateFailed.value = true
  } finally {
    estimating.value = false
  }
}
async function requestCma(payload = {}) {
  if (requesting.value) {
    return
  }
  requesting.value = true
  requestFailed.value = false
  try {
    const unit = decodeURIComponent(obj.unit || '').trim()
    let streetAddress = listing.value.streetAddress || address.value
    if (unit && !streetAddress.includes('#')) {
      streetAddress = `${streetAddress} #${unit}`
    }
    const data = {
      streetAddress,
      city: listing.value.city || '',
      state: listing.value.state || '',
      zipcode: listing.value.zipCode || '',
      source: 'HomeEvaluation',
      evaluationId
    }
    if (payload.propertyType) {
      data.propertyType = payload.propertyType
    }
    const res = await http.post('/evaluation/cma-request', { data })
    if (res.status?.code !== 0 || !res.data?.operateResult) {
      throw new Error('cma request failed')
    }
    canadaValuation.value = { ...canadaValuation.value, cmaRequested: true }
  } catch (e) {
    requestFailed.value = true
  } finally {
    requesting.value = false
  }
}
async function track() {
  const data = {
    address: address.value,
    link: window.location.href,
    heReportId: evaluationId
  }
  const res = await http.post('/evaluation/home-estimate/subscribe', { data })
  if(res.status.code === 0) {
    util.toast('We have received your request and will send you the Home Value updates on a regular basis', 3000)
  }
}
function pushLocation() {
  const url = new URL(window.location.href);
  url.searchParams.set("address", encodeURIComponent(address.value));
  url.searchParams.set("evaluationId", evaluationId);
  window.history.replaceState({}, "", url);
}
</script>
<style lang="scss">
.lofty-home-valuation-step3 {
  display: flex;
  margin-top: 50px;
  padding: 0 40px 40px 40px;
  position: relative;
  z-index: 12;
  min-height: 200px;
  height: fit-content;
  @include media-600 {
    margin-top: 20px;
    flex-wrap: wrap;
    padding: 0 15px 40px 15px;
  }
  .home-map-container {
    width: 50%;
    position: relative;
    @include media-600 {
      width: 100%;
      height: 200px;
    }
  }
  .home-report-result {
    width: 50%;
    background: #fff;
    @include media-600 {
      width: 100%;
    }
    .address-info {
      height: 150px;
      background-color: rgb(244, 244, 244);
      display: flex;
      padding-left: 30px;
      padding-top: 50px;
      @include media-600 {
        height: 100px;
        padding-left: 15px;
        padding-top: 20px;
      }
      .lofty-icon-location_02 {
        font-size: 20px;
        color: rgb(240, 69, 76);
      }
      .address-detail {
        color: rgb(25,25,25);
        margin-left: 20px;
        font-size: 18px;
        line-height: 27px;
        font-family: var(--lofty-font-regular);
        .street {
          font-family: var(--lofty-font-bold);
        }
      }
    }
    .report-info {
      padding: 40px 30px;
      color: rgb(25,25,25);
      @include media-600 {
        padding: 20px 15px;
      }
      .thank-you {
        font-size: 16px;
        line-height: 27px;
        font-family: var(--lofty-font-regular);
      }
    }
    .agent-info {
      height: 150px;
      background-color: rgb(244, 244, 244);
      padding-left: 30px;
      display: flex;
      align-items: center;
      @include media-600 {
        height: 115px;
        padding-left: 15px;
      }
      img {
        width: 60px;
        height: 60px;
        @include media-600 {
          width: 75px;
          height: 75px;
        }
      }
      .agent-detail {
        margin-left: 15px;
        .agent-name {
          color: rgb(25,25,25);
          font-size: 18px;
          font-family: var(--lofty-font-bold);
          margin-bottom: 10px;
          @include media-600 {
            margin-bottom: 8px;
            font-size: 16px;
          }
        }
        .agent-phone::after {
          content: '|';
          margin-left: 10px;
          @include media-600 {
            display: none;
          }
        }
        .agent-phone {
          margin-right: 10px;
          @include media-600 {
            display: block;
            margin-bottom: 6px;
          }
        }
        .agent-phone, .agent-email {
          color: rgba(80, 80, 80, 1);
          font-size: 14px;
          font-family: var(--lofty-font-regular);
        }
      }
    }
  }
}
.result-detail {
  font-family: var(--lofty-font-regular);
  .step3-title {
    color: rgba(80, 80, 80, 1);
    font-size: 14px;
  }
  .price-result {
    margin-top: 10px;
    display: flex;
    align-items: flex-end;
    @include media-600 {
      flex-wrap: wrap;
      :deep(.lofty-tooltip) {
        left: -100px;
      }
    }
    .house-price {
      font-family: var(--lofty-font-regular-serif);
      font-size: 40px;
      line-height: 60px;
      @include media-600 {
        font-size: 30px;
      }
    }
    .lofty_iconfont {
      color: #A8A8A8;
      margin-left: 10px;
      cursor: pointer;
      position: relative;
      bottom: 8px;
      &:hover {
        color: #505050;
      }
    }
    .track {
      color: rgba(76, 132, 255, 1);
      margin-left: 10px;
      cursor: pointer;
      font-size: 14px;
      font-family: var(--lofty-font-regular);
    }
  }
  .price-change {
    display: flex;
    margin-top: 40px;
    @include media-600 {
      margin-top: 20px;
      flex-wrap: wrap;
    }
    .label-title {
      color: rgba(80, 80, 80, 1);
      font-size: 14px;
      font-family: var(--lofty-font-regular);
      margin-bottom: 15px;
    }
    .money {
      font-size: 16px;
      font-family: var(--lofty-font-regular);
      font-weight: 500;
      margin-left: 6px;
    }
    .min-max-container {
        display: flex;
        > span {
          margin: 0 15px;
        }
        .price-wrapper {
          display: flex;
          align-items: center;
          .lofty_iconfont {
            width: 24px;
            height: 24px;
            background-color: rgb(209, 209, 209);
            border-radius: 50%;
            font-size: 12px;
            text-align: center;
            line-height: 24px;
          }
        }
      }
    .last-30 {
      margin-left: 18%;
      @include media-600 {
        margin-left: 0;
        margin-top: 20px;
      }
      .price-trend {
        display: flex;
        align-items: center;
        .lofty_iconfont {
          font-size: 12px;
          margin-left: 10px;
          margin-right: 3px;
        }
        .up, .lofty-icon-arrow_03_up {
          color: rgba(37, 196, 78, 1);
        }
        .down, .lofty-icon-arrow_04_down {
          color: #F0454C;;
        }
      }
    }
  }
}
</style>