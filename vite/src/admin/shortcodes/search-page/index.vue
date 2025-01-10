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
    <div class="form-groups">
      <div class="form-group">
        <label>SEARCH TYPE</label>
        <div>
          <label style="margin-right: 30px">
            <input type="radio" v-model="searchType" value="search" />
            Search
          </label>
          <label>
            <input type="radio" v-model="searchType" value="quick_search" />
            Quick Search
          </label>
        </div>
      </div>

      <template v-if="searchType === 'search'">
        <div class="form-group">
          <label>LAYOUT</label>
          <LayoutConfig v-model="layout" />
        </div>
        <ListingFilter :site-config="pageConfig" class="filters-wrap"/>
      </template>

      <template v-else>
        <div class="form-group">
          <label>LAYOUT</label>
          <Select
              :options="[{label: 'Universal', value: 'universal'}, {label: 'Two-line layout', value: 'two-line'}]"
              :initial-condition="[quick_layout]"
              @update:condition="val=> quick_layout=val[0]"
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
      </template>
    </div>
  </section>
</template>

<script setup>
import {onMounted, onBeforeMount, ref, watch, watchEffect, provide, toRaw, useTemplateRef} from 'vue'
import http from '@/api';
import ListingFilter from '@/admin/common/ListingFilter.vue';
import Select from '@/admin/common/components/singleSelect.vue'
import MultiSelect from '@/admin/common/components/multiSelect.vue'
import {base64Encode} from '@/admin/utils.js'
import {showToast} from '@/admin/ui/constant.js'
import LayoutConfig from "@/admin/common/Layout.vue"

const searchType=ref('search')

// search config
const layout=ref('map-grid')
const allConditions=ref([])
provide('allConditions', allConditions)

// quick search config
const quick_layout=ref('universal')
const quick_listing_filters=ref([])
let quick_listing_options=[]

const pageConfig=ref({})

async function getQuickSearchFilters(options){
  if(options.value.length > 0) return;
  const url=`/wp-plugin/admin/listing-search/quickSearch/conditions`
  try {
    const response = await http.get(url);
    if (response?.status?.code !== 0) {
      throw new Error(`HTTP error! status: ${response?.status?.msg}`);
    }
    options.value=response.data
    quick_listing_options=response.data
  } catch (error) {
  }
}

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

const copied=ref(false)
const saving=ref(false)

async function onCopy(){
  let config={};
  let shortcode='';

  if(saving.value) return

  if(searchType.value === 'search'){
    const values=allConditions.value.map((group)=> {
      return {data: toRaw(group.data || {})}
    }).filter(Boolean);

    // when copy search config, first save to db, return filter_name
    // const encodeFilters=base64Encode(JSON.stringify(values))
    try{
      const res=await saveShortcodeSearchConditions(values)
      config={
        search_type: searchType.value,
        layout: layout.value,
        listing_filters: values,
        listing_filters_name: res,
      }

      console.log('shortcode config: ', config)
      shortcode=`[lofty_idx_listing_page search_type=${config.search_type} layout=${config.layout} listing_filters_name=${res}]`
      await copyShortcode(shortcode);
    } catch (err){
      showToast('Failed to copy shortcode: ' + err.message, {err: true})
    }

  } else {
    const values=quick_listing_options.filter(v=> quick_listing_filters.value.includes(v.value || v.name))
    config={
      search_type: searchType.value,
      layout: quick_layout.value,
      quick_listing_filters: values,
    }
    console.log('shortcode config: ', config)
    const encodeFilters=base64Encode(JSON.stringify(values))
    shortcode=`[lofty_idx_listing_page search_type=${config.search_type} layout=${config.layout} quick_listing_filters=${encodeFilters}]`
    await copyShortcode(shortcode);
  }
}

async function copyShortcode(code=''){
  if (navigator.clipboard && navigator.clipboard.writeText) {
    try {
      await navigator.clipboard.writeText(code);
      copied.value = true;
      setTimeout(() => {
        copied.value = false;
      }, 2000);
    } catch (err) {
      // Fallback method
      fallbackCopyTextToClipboard(code);
    }
  } else {
    // Fallback for browsers without clipboard API
    fallbackCopyTextToClipboard(code);
  }
}

function fallbackCopyTextToClipboard(text) {
  const textArea = document.createElement("textarea");
  textArea.value = text;

  // Avoid scrolling to bottom
  textArea.style.top = "0";
  textArea.style.left = "0";
  textArea.style.position = "fixed";

  document.body.appendChild(textArea);
  textArea.focus();
  textArea.select();

  try {
    const successful = document.execCommand('copy');
    if (successful) {
      copied.value = true;
      setTimeout(() => {
        copied.value = false;
      }, 2000);
    }
  } catch (err) {
    console.error('Unable to copy', err);
  }

  document.body.removeChild(textArea);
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

.filters-wrap {
  padding: 0;
  border-top: none;
  padding-bottom: 30px;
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