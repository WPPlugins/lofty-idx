<template>
  <PageLayout title="Featured Listings" description="Generate and configure the shortcode of various styles featured Listings page, then create a new WordPress page and insert the shortcode into it.">
    <template #button>
      <span v-if="copied">Copied!</span>
      <button v-else :class="['btn-save', {'disable': saving}]" @click.prevent="onCopy">Copy to clipboard</button>
    </template>
    <ListingFilter :site-config="pageConfig" style="border-top: 0"/>
    <StyleConfig :config="defaultStyleConfig" @update="updateStyleConfig" ref="styleConfig"></StyleConfig>
  </PageLayout>
</template>

<script setup>
import { ref, provide, toRaw, useTemplateRef, onBeforeMount } from 'vue'
import http from '@/api';
import ListingFilter from '@/admin/common/ListingFilter.vue';
import { mergeDefaults } from '@/admin/utils.js'
import {showToast} from '@/admin/ui/constant.js'
import StyleConfig from "@/admin/idx-pages/featured-listings/styleConfig.vue";
import PageLayout from "@/admin/common/PageLayout.vue";
import {useCopy} from '@/hooks/useCopy.js'
import defaultStyleConfig from './default-style-config';

const allConditions=ref([])
provide('allConditions', allConditions)

const {copied, copyCode}=useCopy()
const saving=ref(false)

const pageConfig=ref({})

const styleConfigRef=useTemplateRef('styleConfig')

const styleData=ref({})
function updateStyleConfig(styleConfigData){
  styleData.value=styleConfigData
}

async function getInitialPageInfo() {
  const url = `/wp-plugin/admin/featured-listing/init-info`;
  try {
    const response = await http.get(url);
    if (response?.status?.code !== 0) {
      throw new Error(`HTTP error! status: ${response?.status?.msg}`);
    }
    const data = response.data;
    const {
      featureListingId,
      featureListingName,
      pluginPage = {},
      pageConfigMap = {},
    } = data;
    const defaultConfig = {
      pageName: "Featured Listings Page",
      uri: "feature-listing", // fixed value
      layout: "map-grid", // map, map-grid
    };
    pageConfig.value = mergeDefaults(
        {...pluginPage, id: featureListingId, name: featureListingName, styleConfig: pageConfigMap},
        defaultConfig,
        {overrideEmpty: true}
    );
  } catch (error) {
    console.error("Error fetching initial page info:", error);
  }
}

const fetching = ref(false);
onBeforeMount(async () => {
  fetching.value = true;
  try {
    await getInitialPageInfo();
  } catch (error) {
    showToast("Error fetching page info:" + error.message, { err: true });
  } finally {
    fetching.value = false;
  }
});

async function saveShortcodeSearchConditions(values=[]) {
  try {
    saving.value=true
    const res = await http.post('/wp-plugin/admin/listing-search/short-code/saveOrUpdate', {
      data: {
        values
      }
    })
    if (res.status.code !== 0) {
      throw Error(res.status.message)
    }
    return res.data
  } catch (err) {
    showToast('Save shortcode config failed: ' + err.message, {err: true})
  } finally {
    saving.value=false
  }
}

async function onCopy(){
  let shortcode='';

  if(saving.value) return

  // get style config
  const curStyleConfig = styleConfigRef.value.getCurrentConfig()
  const { featuredListingStyle: layout } = curStyleConfig

  const values=allConditions.value.map((group)=> {
    return {data: toRaw(group.data || {})}
  }).filter(Boolean);

  try{
    const res=await saveShortcodeSearchConditions(values)
    const layoutConfig = JSON.parse(JSON.stringify(curStyleConfig[layout] || {}));
    const buttonText = layoutConfig.buttonText;
    const title = layoutConfig.title;
    delete layoutConfig.buttonText;  // 为什么单独处理这个呢？因为这个字符串可能包含有空格，需要用双引号包裹起来，这样的话shortCode才可以识别
    delete layoutConfig.title;
    const encodeLayoutConfig = JSON.stringify(layoutConfig).replace(/"/g, '');
    shortcode=`[lofty_idx_featured_listing layout=${layout} button_text="${buttonText}" title="${title||''}" layout_config=${encodeLayoutConfig} listing_filters_name=${res}]`
    await copyCode(shortcode);
  } catch (err){
    showToast('Failed to copy shortcode: ' + err.message, {err: true})
  }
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