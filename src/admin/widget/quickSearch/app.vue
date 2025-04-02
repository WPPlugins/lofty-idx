<template>
  <!--这个组件被一个form表单包裹着，所以不要写原生的form表单元素-->
  <div class="lofty-admin-widget-config" :style="{height: open ? '350px': 'unset'}">
    <div class="form-group">
      <label>LAYOUT</label>
      <div class="lofty-fake-radio-container" @click="quick_layout = 'universal'">
        <span class="lofty-fake-radio" :class="{active: quick_layout === 'universal'}"></span>
        <span>Universal</span>
      </div>
      <img class="lofty-layout-img" width="400" :src="universalSrc" alt="">
      <div class="lofty-fake-radio-container" @click="quick_layout = 'two-line'">
        <span class="lofty-fake-radio" :class="{active: quick_layout === 'two-line'}"></span>
        <span>Two-line layout</span>
      </div>
      <img class="lofty-layout-img" width="400" :src="twoLineSrc" alt="">
    </div>
    <div class="form-group">
      <label style="width: 100%">SHOW LISTING FILTER</label>
      <MultiSelect
          :initial-condition="quick_listing_filters"
          @update:condition="val => quick_listing_filters = val"
          @toggle="val => open = val"
          :get-option-func="getQuickSearchFilters"
          any-label="None"
      />
    </div>
    <div class="lofty-widget-save" :class="{disabled: disableSave}" @click="saveConfig">
      {{ disableSave ? 'Saved': 'Save'}}
    </div>
  </div>
</template>

<script setup>
import universalImg from '@/static/layout-universal.png';
import twoLineImg from '@/static/layout-two-line.png';
import MultiSelect from "@/admin/common/components/multiSelect.vue";
import http from "@/api/index.js";
const universalSrc = LoftyIdxUtils.static_url(universalImg);
const twoLineSrc = LoftyIdxUtils.static_url(twoLineImg);
const { id, initData } = defineProps({ id: String, initData: Object})
const quick_layout = ref(initData.layout || 'universal');
const quick_listing_filters = ref((initData.quick_listing_filters || []).map(item => item.name))
const quick_listing_options = ref([])
const selectedOption = computed(()=>{
  return quick_listing_options.value.filter(v=> quick_listing_filters.value.includes(v.value || v.name))
})
const open = ref(false);
const widgetId = id.split('-')[1];
const disableSave = ref(true)
watch([quick_layout, selectedOption], async ()=>{
  disableSave.value = false
})

async function saveConfig() {
  if(!widgetId) {
    return
  }
  const res = await http.post('/widget/save/quickSearch', {
    action: 'lofty_widget_save',
    data: {
      widget_id: widgetId,
      config: {
        layout: quick_layout.value,
        quick_listing_filters: selectedOption.value
      }
    }
  })
  if(res.data) {
    disableSave.value = true
  }
}
async function getQuickSearchFilters(options){
  if(options.value.length > 0) return;
  const url=`/wp-plugin/admin/listing-search/quickSearch/conditions`
  const response = await http.get(url);
  options.value = response.data
  quick_listing_options.value = response.data
}

</script>
<style scoped lang="scss">
.form-groups {
  padding: 22px 20px 20px;
}
.form-group {
  display: flex;
  flex-direction: column;
  row-gap: 8px;
  margin-bottom: 20px;
  input {
    width: max-content;
  }

  label {
    width: 100px;
    font-weight: 500;
    font-size: 11px;
    color: $gray-800;
  }
  .lofty-layout-img {
    border: solid 1px #dddddd;
  }
}
.lofty-admin-widget-config {
  padding-top: 30px;
  padding-bottom: 10px;
  background: #fff;
  .lofty-fake-radio-container {
    display: flex;
    align-items: center;
    cursor: pointer;
    .lofty-fake-radio {
      display: inline-block;
      width: 14px;
      height: 14px;
      border-radius: 50%;
      border: 1px solid #949494;
      margin-right: 6px;
    }
    .active::before {
      display: block;
      content: '';
      width: 10px;
      height: 10px;
      border-radius: 50%;
      margin: 2px;
      background-color: #3858E9;
    }
  }
  .lofty-widget-save {
    position: absolute;
    right: 15px;
    font-size: 13px;
    width: 50px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #2271b1;
    border: solid 1px #2271b1;
    color: #fff;
    border-radius: 3px;
    cursor: pointer;
  }
  .disabled {
    color: #a7aaad;
    background: #f6f7f7;
    border-color: #dcdcde;
    cursor: default;
  }
}
</style>