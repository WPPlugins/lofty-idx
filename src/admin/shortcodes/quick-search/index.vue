<template>
  <PageLayout title="Quick Search" description="Integrate a streamlined and user-friendly search interface directly into your WordPress page, providing a clean, intuitive experience that allows users to easily find what they're looking for.">
    <template #button>
      <span v-if="copied">Copied!</span>
      <button v-else class="btn-save" @click.prevent="onCopy">Copy to clipboard</button>
    </template>
    <div class="form-groups">
      <MetaTags class="listing-groups" ref="metaTags" v-model="metaTagHtml" isShortCode/>
      <div class="form-group mt20">
        <label>LAYOUT</label>
        <Select
            :options="[{label: 'Universal', value: 'universal'}, {label: 'Two-line layout', value: 'two-line'}]"
            :initial-condition="[layout]"
            @update:condition="val=> layout=val[0]"
        />
      </div>
      <div class="form-group">
        <label style="width: 100%">{{ 'Show Listing Filter'.toUpperCase() }}</label>
        <MultiSelect
            :initial-condition="quick_listing_filters"
            @update:condition="val=> quick_listing_filters = val"
            :get-option-func="getQuickSearchFilters"
            any-label="None"
        />
      </div>
      <ListingFilter @ready="dateFields=$event"
                     class="market-report-short-code search-page-filter"
                     :maxGroupNumber="1"/>
    </div>
  </PageLayout>
</template>

<script setup>
import { ref, provide, useTemplateRef} from 'vue'
import http from '@/api';
import Select from '@/admin/common/components/singleSelect.vue'
import MultiSelect from '@/admin/common/components/multiSelect.vue'
import PageLayout from "@/admin/common/PageLayout.vue";
import MetaTags from "@/admin/common/MetaTags.vue";
import { base64Encode } from "@/admin/utils.js";
import { useCopy } from '@/hooks/useCopy.js'
import ListingFilter from "@/admin/common/ListingFilter.vue";
import { getStringFromCondition } from "@/admin/shortcodes/common.js";
const { copyCode, copied } = useCopy()

// quick search config
const allConditions = ref([])
const layout = ref('universal')
const quick_listing_filters = ref([])
provide('allConditions', allConditions)

// page-config
const metaTagHtml = ref('')
const metaTagsRef = useTemplateRef('metaTags')
let dateFields = []
async function getQuickSearchFilters(options){
  if(options.value.length > 0) return;
  const response = await http.get('/wp-plugin/admin/listing-search/quickSearch/conditions');
  options.value = response.data
}
function onCopy(){
  let shortcode='';
  const meta = base64Encode(metaTagsRef.value.getValueString());
  let str = '';
  if(allConditions.value[0]) {
    const condition = allConditions.value[0].data
    str = getStringFromCondition(condition, dateFields)
  }
  const list = quick_listing_filters.value.join(',')
  shortcode=`[lofty_idx_quick_search layout=${layout.value} quick_listing_filters="${list}" ${str} meta=${meta}]`
  copyCode(shortcode);
}
</script>

<style lang="scss" scoped>
.mt20 {
  margin-top: 20px;
}
.form-groups {
  padding: 22px 20px 20px;
}
.search-page-filter {
  padding-left: 0;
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

</style>