<template>
  <PageLayout title="Sold Listings" description="Generate and configure the shortcode of sold listings page, then create a new WordPress page and insert the shortcode into it.">
    <template #button>
      <span v-if="copied">Copied!</span>
      <button v-else class="btn-save" @click.prevent="onCopy">Copy to clipboard</button>
    </template>

    <div class="form-groups">
      <div class="form-group">
        <label>LAYOUT</label>
        <LayoutConfig v-model="layout" />
      </div>
      <MetaTags class="listing-groups" ref="metaTags" v-model="metaTagHtml" isShortCode/>
      <ListingFilter @ready="dateFields=$event"
                     class="market-report-short-code filters-wrap"
                     :is-sold="true" :maxGroupNumber="1"/>
    </div>
  </PageLayout>
</template>

<script setup>
import {ref, provide, useTemplateRef} from 'vue'
import ListingFilter from '@/admin/common/ListingFilter.vue';
import PageLayout from "@/admin/common/PageLayout.vue";
import LayoutConfig from "@/admin/common/Layout.vue"
import MetaTags from "@/admin/common/MetaTags.vue";
import { base64Encode } from "@/admin/utils.js";
import { useCopy } from '@/hooks/useCopy.js'
import DateFormat from "@/common/format/date-format.js";
const { copyCode, copied } = useCopy()

const layout = ref('map-grid')
const allConditions = ref([])
provide('allConditions', allConditions)
provide('listingFilterExcludeFields', ref(['listingStatus']))
provide('listingFilterLabelMap', ref({
  price: 'Sold Price'
}))

const metaTagHtml = ref('')
const metaTagsRef = useTemplateRef('metaTags')
let dateFields = []
function onCopy() {
  let shortcode='';
  const meta = base64Encode(metaTagsRef.value.getValueString());
  let str = '';
  if(allConditions.value[0]) {
    const condition = allConditions.value[0].data
    for(let key in condition) {
      // 因为shortCode会把大写转小写，所以, 要把key里面的所有大写字母 X 转化为 -x
      const newKey = key.replace(/([A-Z])/g, '-$1').toLowerCase();
      if (key === 'location') { // location是嵌套结构 需要扁平化一层，因为shortCode无法解析复杂的结构
        for(let place in condition.location) {
          const newPlace = place.replace(/([A-Z])/g, '-$1').toLowerCase();
          str += `location_${newPlace}="${(condition.location[place]).join('|')}" `;
        }
      } else if (dateFields.includes(key)) {
        str += `date_${newKey}="${toDate(condition[key])}" `;
      } else if (Array.isArray(condition[key])) {
        str += `list_${newKey}="${(condition[key]).join('|')}" `;
      } else if (typeof condition[key] !== 'object') {  // boolean or string
        str += `${newKey}="${condition[key]}" `;
      }
    }
  }
  shortcode=`[lofty_idx_sold_listing layout=${layout.value} ${str} meta="${meta}"]`
  copyCode(shortcode);
}
function toDate(str = ',') {
  const arr = str.split(',')
  if(arr[0]) {
    arr[0] = DateFormat('yyyy/MM/dd', +arr[0])
  }
  if(arr[1]) {
    arr[1] = DateFormat('yyyy/MM/dd', +arr[1])
  }
  return arr.join(',')
}
</script>

<style lang="scss" scoped>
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
}

.filters-wrap {
  margin-top: 20px;
  border-top: none;
  padding: 0 0 30px;
}
</style>