<template>
  <PageLayout title="Sold Listings" description="Generate and configure the shortcode of sold listings page, then create a new WordPress page and insert the shortcode into it.">
    <template #button>
      <span v-if="copied">Copied!</span>
      <button v-else :class="['btn-save', {'disable': saving}]" @click.prevent="onCopy">Copy to clipboard</button>
    </template>

    <div class="form-groups">
      <div class="form-group">
        <label>LAYOUT</label>
        <LayoutConfig v-model="layout" />
      </div>
      <ListingFilter :site-config="pageConfig" class="filters-wrap" :is-sold="true"/>
    </div>
  </PageLayout>
</template>

<script setup>
import { ref, provide, toRaw } from 'vue'
import http from '@/api';
import ListingFilter from '@/admin/common/ListingFilter.vue';
import PageLayout from "@/admin/common/PageLayout.vue";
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
  padding: 0;
  border-top: none;
  padding-bottom: 30px;
}
</style>