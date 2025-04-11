<template>
  <PageLayout title="Featured Listings" description="Generate and configure the shortcode of various styles featured Listings page, then create a new WordPress page and insert the shortcode into it.">
    <template #button>
      <span v-if="copied">Copied!</span>
      <button v-else class="btn-save" @click.prevent="onCopy">Copy to clipboard</button>
    </template>
    <div class="form-groups">
      <MetaTags class="listing-groups" ref="metaTags" v-model="metaTagHtml" isShortCode/>
      <ListingFilter
          class="market-report-short-code"
          @ready="dateFields=$event"
          :maxGroupNumber="1"
          style="padding-left: 0"/>
      <StyleConfig :config="defaultStyleConfig" @update="updateStyleConfig" ref="styleConfig" style="padding-left: 0"></StyleConfig>
    </div>
  </PageLayout>
</template>

<script setup>
import { ref, provide, useTemplateRef } from 'vue'
import ListingFilter from '@/admin/common/ListingFilter.vue';
import StyleConfig from "@/admin/idx-pages/featured-listings/styleConfig.vue";
import PageLayout from "@/admin/common/PageLayout.vue";
import { useCopy } from '@/hooks/useCopy.js'
import defaultStyleConfig from './default-style-config';
import { getStringFromCondition } from '../common.js';
import MetaTags from "@/admin/common/MetaTags.vue";
import {base64Encode} from "@/admin/utils.js";

const allConditions = ref([])
provide('allConditions', allConditions)
// page-config
const metaTagHtml = ref('')
const metaTagsRef = useTemplateRef('metaTags')
let dateFields = []
const { copied, copyCode} = useCopy()
const styleConfigRef = useTemplateRef('styleConfig')
const styleData = ref({})
function updateStyleConfig(styleConfigData){
  styleData.value=styleConfigData
}
function onCopy(){
  let shortcode = '';
  const meta = base64Encode(metaTagsRef.value.getValueString());
  let str = '';
  if(allConditions.value[0]) {
    const condition = allConditions.value[0].data
    str = getStringFromCondition(condition, dateFields)
  }
  const curStyleConfig = styleConfigRef.value.getCurrentConfig()
  const { featuredListingStyle: layout } = curStyleConfig
  const layoutConfig = JSON.parse(JSON.stringify(curStyleConfig[layout] || {}));
  const buttonText = layoutConfig.buttonText;
  const title = layoutConfig.title;
  delete layoutConfig.buttonText;  // 为什么单独处理这个呢？因为这个字符串可能包含有空格，需要用双引号包裹起来，这样的话shortCode才可以识别
  delete layoutConfig.title;
  const encodeLayoutConfig = JSON.stringify(layoutConfig).replace(/"/g, '');
  shortcode=`[lofty_idx_featured_listing layout=${layout} button_text="${buttonText}" title="${title||''}" layout_config="${encodeLayoutConfig}" ${str} meta="${meta}"]`
  copyCode(shortcode);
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
</style>