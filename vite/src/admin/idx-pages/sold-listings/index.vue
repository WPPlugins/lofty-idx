<template>
  <div class="lofty-searchPage-container">
    <header>
      <h1>Sold Listings</h1>
      <p class="description">Create and showcase a curated selection of sold listings on IDX pages, highlighting market activity and building trust to attract potential clients and drive future leads.</p>
    </header>

    <div class="header">
      <h2>Configuration</h2>
      <button :class="['btn-save', {'disable': disableSave}]" @click.prevent="onSave">{{saving ? 'Saving..' : 'Save'}}</button>
    </div>

    <section class="configuration">
      <div class="form-groups">
        <div class="form-group">
          <label>PAGE NAME</label>
          <input
              type="text"
              placeholder="Type something..."
              v-model="pageConfig.pageName"
              class="page-name"
              maxlength="100"
              :readonly="readonlyMode"
          >
        </div>

        <div class="form-group">
          <label>PAGE URL</label>
          <div class="url-input">
            <div v-if="fetching">Loading page url..</div>
            <template v-else>
              <span class="domain">{{domain}}</span>
              <span class="separator">/</span>
              <input type="text" value="sold-listing" readonly class="page-url-suffix">
            </template>
          </div>
        </div>

        <div class="form-group">
          <label>META TAGS</label>
          <textarea
              name="meta-tags"
              rows="7"
              maxlength="500"
              v-model="pageConfig.metaTag"
              :placeholder="metaTagPlaceholder"
              :readonly="readonlyMode"
          ></textarea>
        </div>

        <div class="form-group">
          <label>LAYOUT</label>
          <LayoutConfig v-model="pageConfig.layout" />
        </div>
      </div>

      <ListingFilter :site-config="pageConfig" :is-sold="true" />
      <Loading :loading="fetching"/>

    </section>
  </div>
</template>

<script setup>
import { onBeforeMount, ref, provide, toRaw } from 'vue'
import http from '@/api';
import ListingFilter from '@/admin/common/ListingFilter.vue';
import {v4 as uuid} from "uuid";
import {mergeDefaults} from '@/admin/utils.js'
import Loading from '@/admin/ui/loading.vue'
import {showToast} from "@/admin/ui/constant.js"
import LayoutConfig from "@/admin/common/Layout.vue"

const allConditions=ref([])
provide('allConditions', allConditions)

// listing filter exclude fields
provide('listingFilterExcludeFields', ref(['listingStatus']))

// listing filter label map, override current label
provide('listingFilterLabelMap', ref({
  // name => label
  price: 'Sold Price'
}))

const pageInfo=ref({})
const pageConfig=ref({})

const domain=computed(()=> {
  if(pageConfig.value.domain?.startsWith('http')) return pageConfig.value.domain
  return 'https://' + (pageConfig.value.domain || location.host)
})
const metaTagPlaceholder=computed(()=> '<meta name="description" content="" />')

async function getInitialPageInfo(){
  const url=`/wp-plugin/admin/listing-search/sold-listing/init-info`
  try {
    const response = await http.get(url);
    if (response?.status?.code !== 0) {
      throw new Error(`HTTP error! status: ${response?.status?.msg}`);
    }
    const data=response.data;
    const {soldListingId, pluginPage={}, soldListingValues=[]}=data
    pageInfo.value = data;
    const defaultConfig={
      pageName: 'Sold Listings Page',
      uri: 'sold-listing',  // fixed value
      // domain: '',
      layout: 'map-grid', // map, map-grid
      metaTag: ''
    }
    const config = mergeDefaults(
        {...pluginPage, id: soldListingId},
        defaultConfig, {overrideEmpty: true}
    )
    pageConfig.value=config

    // initial listing values
    allConditions.value=soldListingValues.map(v=> {
      const orderKeys = Object.keys(v.data)
      if(!('orderKeys' in v)){
        return {...v, orderKeys}
      }
      // normalize initial order keys
      if(v.orderKeys?.length !== orderKeys.length){
        // dirty data
        return {...v, orderKeys};
      }
      return v
    })
  } catch (error) {
    console.error('Error fetching initial page info:', error);
  }
}

const fetching=ref(false)

onBeforeMount(async ()=> {
  fetching.value=true
  try{
    await getInitialPageInfo();
  } catch (error) {
    console.error('Error fetching page info:', error.message);
    showToast('Error fetching page info:' + error.message, {err: true})
  }finally {
    fetching.value=false
  }
});

const saving=ref(false)
const disableSave=computed(()=> {
  return !pageConfig.value?.id || !pageConfig.value?.pageName || saving.value
})
const readonlyMode=computed(()=>{
  return fetching.value || saving.value
})

async function savePageConfig(){
  const {pageName, metaTag, layout}=pageConfig.value
  const response = await http.post(`/wp-plugin/admin/common/page/setting/update`, {
    data: {
      type: pageConfig.value.type || 'sold_listing',
      pageName,
      metaTag,
      layout
    }
  });
  if (response?.status?.code !== 0) {
    throw new Error(response?.status?.msg);
  }
  // response.data is bool
  if(response.data){
    pageConfig.value = {...pageConfig.value, pageName, metaTag, layout};
  }
}
async function saveListingFilters(){
  const values=allConditions.value.map((group)=> {
    const rawData=toRaw(group);
    let {data={}, orderKeys=[]}=rawData
    const dataKeys=Object.keys(data)
    // final check order keys, keep with data
    orderKeys=orderKeys.filter(v=> dataKeys.includes(v))
    return {
      data,
      // uiConfig: {},
      onlyId: uuid(),
      orderKeys,
    }
  }).filter(Boolean);
  const params={
    id: pageConfig.value.id,
    name: 'Sold Listings',
    sort: 'SOLD_DATE_DESC',
    listingType: 4,
    values
  }
  // console.log('save page params: ', params)
  const response = await http.post(`/wp-plugin/admin/listing-search/searchCondition/saveOrUpdate`, {
    data: params
  });
  if (response?.status?.code !== 0) {
    throw new Error(response?.status?.msg);
  }
}
async function onSave(){
  if(disableSave.value) return
  try{
    saving.value = true
    await Promise.all([savePageConfig(), saveListingFilters()])
    showToast('Save succeed')
  } catch (err){
    console.error('Error save page:', err);
    showToast('Save failed. Please try again', {err: true})
  } finally {
    saving.value = false
  }
}
</script>

<style lang="scss" scoped>
@use '@/styles/common/variables' as *;
@use '@/styles/common/mixins' as *;
.lofty-searchPage-container {
  display: flex;
  flex-direction: column;
  height: 100%;
  header {
    margin-bottom: 14px;
    > h1 {
      @include heading-xl;
      color: $gray-900;
      margin-top: 0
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
    > button.btn-save {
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

input[type="text"], select {
  width: 100%;
  height: 40px;
  padding: 5px 12px;
  border: 1px solid $gray-600;
  border-radius: $radius-small;
  font-size: 14px;
  box-shadow: none;
  &:hover,
  &:focus {
      border-color: $color-theme;
  }
}

.url-input {
  display: flex;
  align-items: center;
  gap: 4px;
}

.domain {
  color: $gray-700;
  font-size: 14px;
  white-space: nowrap;
}

.separator {
  color: #666;
}

.page-url-suffix {
  cursor: not-allowed;
  background-color: white;
}

textarea[name=meta-tags] {
  background-color: $gray-100;
  color: $black;
  border: 1px solid $gray-100;
  padding: 12px;
  &:hover {
    border-color: $color-theme;
  }
}

.layout-group {
  width: 100%;
  max-width: 100% !important;
  padding: 5px 12px !important;
}
</style>