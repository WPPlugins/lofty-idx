<template>
  <header>
    <h1>Shortcodes</h1>
    <p class="description">Generate and configure a set of real estate professional listing, lead, search shortcodes.</p>
  </header>

  <div class="header">
    <h2>Configuration</h2>
    <span v-if="copied">Copied!</span>
    <button v-else :class="['btn-copy', {'disable': saving}]" @click.prevent="onCopy">Copy to clipboard</button>
  </div>

  <section class="configuration">
    <ListingFilter :site-config="pageConfig" />
    <StyleConfig :config="defaultStyleConfig" @update="updateStyleConfig" ref="styleConfig"></StyleConfig>
  </section>
</template>

<script setup>
import { ref, provide, toRaw, useTemplateRef, onBeforeMount, watch } from 'vue'
import http from '@/api';
import ListingFilter from '@/admin/common/ListingFilter.vue';
import { base64Encode, mergeDefaults } from '@/admin/utils.js'
import {showToast} from '@/admin/ui/constant.js'
import StyleConfig from "@/admin/idx-pages/featured-listings/styleConfig.vue";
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
      featuredListingValue = [],
    } = data;
    const defaultConfig = {
      pageName: "Featured Listings Page",
      uri: "feature-listing", // fixed value
      layout: "map-grid", // map, map-grid
      metaTag: "",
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
  let config={};
  let shortcode='';

  if(saving.value) return

  // get style config
  const curStyleConfig=styleConfigRef.value.getCurrentConfig()
  const {featuredListingStyle: layout}=curStyleConfig

  const values=allConditions.value.map((group)=> {
    return {data: toRaw(group.data || {})}
  }).filter(Boolean);

  try{
    const res=await saveShortcodeSearchConditions(values)
    const layoutConfig=curStyleConfig[layout] || {}
    const encodeLayoutConfig=base64Encode(JSON.stringify(layoutConfig))

    config={
      listing_filters: values,
      listing_filters_name: res,
      layout,
      layout_config: layoutConfig,
      encode_layout_config: encodeLayoutConfig
    }
    console.log('shortcode config: ', config)

    shortcode=`[lofty_idx_featured_listing layout=${layout} layout_config=${encodeLayoutConfig} listing_filters_name=${res}]`
    await copyCode(shortcode);
  } catch (err){
    showToast('Failed to copy shortcode: ' + err.message, {err: true})
  }
}
</script>

<style lang="scss" scoped>
@use '@/styles/common/variables' as *;
@use '@/styles/common/mixins' as *;

header {
  margin-bottom: 14px;
  > h1 {
    @include heading-xl;
    color: $gray-900;
    margin-top: 0;
  }
  > p {
    @include body-md;
    color: $gray-700;
  }
}
.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  height: 50px;
  box-sizing: border-box;
  padding: 13px 20px;
  border-bottom: 1px solid $gray-300;
  background: white;
  h2 {
    font-size: 16px;
    color: $gray-900;
  }
  > button.btn-copy {
    padding: 7px 25px;
    background-color: $color-theme;
    color: $white;
    border-radius: $radius-small;
    outline: none;
    border: none;
    cursor: pointer;
    &:hover {
      background-color: $color-theme-darker-10;
    }
    &.disable {
      opacity: 0.5;
      cursor: not-allowed;
    }
  }
}
.configuration {
    background: white;
    flex: 1;
    overflow: auto;
}

.form-groups {
  padding: 22px 20px 10px;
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

.url-input {
  display: flex;
  align-items: center;
  gap: 4px;
}
.separator {
  color: #666;
}
.layout-group {
  width: 100%;
  max-width: 100% !important;
  padding: 5px 12px !important;
}
</style>