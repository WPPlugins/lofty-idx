<template>
  <header>
    <h1>Shortcodes</h1>
    <p class="description">Generate and configure a set of real estate professional listing, lead, search shortcodes.</p>
  </header>

  <div class="header">
    <h2>Configuration</h2>
    <span v-if="copied">Copied!</span>
    <button v-else :class="['btn-copy', { 'disable': saving }]" @click.prevent="onCopy">Copy to clipboard</button>
  </div>

  <section class="configuration">
    <div class="form-groups">
      <div class="form-group">
        <label>LAYOUT</label>
        <LayoutConfig v-model="layout" />
      </div>
      <ListingFilter :site-config="pageConfig" class="filters-wrap" :is-sold="true"/>
    </div>
  </section>
</template>

<script setup>
import { ref, provide, toRaw } from 'vue'
import http from '@/api';
import ListingFilter from '@/admin/common/ListingFilter.vue';
import Select from '@/admin/common/components/singleSelect.vue'
import { showToast } from '@/admin/ui/constant.js'
import {useCopy} from '@/hooks/useCopy.js'
import LayoutConfig from "@/admin/common/Layout.vue"

const layout = ref('map-grid')
const allConditions = ref([])
provide('allConditions', allConditions)

provide('listingFilterExcludeFields', ref(['listingStatus']))

provide('listingFilterLabelMap', ref({
  price: 'Sold Price'
}))

const pageConfig = ref({})
const {copied, copyCode}=useCopy()
const saving = ref(false)

async function saveShortcodeSearchConditions(values = []) {
  try {
    saving.value = true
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
    showToast('Save shortcode config failed: ' + err.message, { err: true })
  } finally {
    saving.value = false
  }
}

async function onCopy() {
  let config = {};
  let shortcode = '';

  if (saving.value) return

  const values = allConditions.value.map((group) => {
      return { data: toRaw(group.data || {}) }
    }).filter(Boolean);

    // when copy search config, first save to db, return filter_name
    try {
      const res = await saveShortcodeSearchConditions(values)
      config = {
        layout: layout.value,
        listing_filters: values,
        listing_filters_name: res,
      }
      console.log('shortcode config: ', config)
      shortcode = `[lofty_idx_sold_listing layout=${config.layout} listing_filters_name=${res}]`
      await copyCode(shortcode);
    } catch (err) {
      showToast('Failed to copy shortcode: ' + err.message, { err: true })
    }
}
</script>

<style lang="scss" scoped>
@use '@/styles/common/variables' as *;
@use '@/styles/common/mixins' as *;

header {
  margin-bottom: 14px;

  >h1 {
    @include heading-xl;
    color: $gray-900;
    margin-top: 0;
  }

  >p {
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

  >button.btn-copy {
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
}</style>