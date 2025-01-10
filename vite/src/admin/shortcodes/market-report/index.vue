<template>
  <div class="lofty-marketReport-container">
    <header>
      <h1>Market Report</h1>
      <p class="description">
        Generate and present a dynamic IDX and comprehensive Market Report on
        the dedicated platform, improving market transparency and attracting
        investor attention to fuel business opportunities.
      </p>
    </header>

    <div class="header">
      <h2>Configuration</h2>
      <span v-if="copied">Copied!</span>
      <button
        v-else
        :class="['btn-copy', { disable: saving }]"
        :disabled="cannotCopy"
        @click.prevent="onCopy"
      >
        Copy to clipboard
      </button>
    </div>

    <section class="configuration">
      <ListingFilter :maxGroupNumber="1" :config="listingConfig" />
      <ReportConfig @update="updateConfig" />
    </section>
  </div>
</template>

<script setup>
import { ref, provide, toRaw, useTemplateRef, onBeforeMount, watch, computed } from "vue";
import http from "@/api";
import ListingFilter from "@/admin/common/ListingFilter.vue";
import ReportConfig from "./config.vue";
import { base64Encode, mergeDefaults } from "@/admin/utils.js";
import { showToast } from "@/admin/ui/constant.js";
import { useCopy } from "@/hooks/useCopy.js";
import {isObject} from '@/util/index.js'

const listingConfig = {
  title: "Market Criteria",
  tip: "The selected Listings will be compiled statistics",
  criteriaUrl: "/wp-plugin/market-report/conditions",
  listingCountUrl: "/wp-plugin/market-report/match-count",
  isMarketReport: true,
};

const allConditions = ref([
  { data: { location: {} }, orderKeys: ["location"], requiredKey: ["location"] },
]);
provide("allConditions", allConditions);

const { copied, copyCode } = useCopy();
const saving = ref(false);

let currentConfigData = ref({});
function updateConfig({ configData }) {
  currentConfigData.value = configData;
}

async function saveShortcodeSearchConditions(values = []) {
  try {
    saving.value = true;
    const res = await http.post(
      "/wp-plugin/admin/listing-search/short-code/saveOrUpdate",
      {
        headers: { "Content-Type": "application/json" },
        data: {
          values,
          filterNamePre: "WP_MP_",
        },
      }
    );
    if (res.status.code !== 0) {
      throw Error(res.status.message);
    }
    return res.data;
  } catch (err) {
    showToast("Save shortcode config failed: " + err.message, { err: true });
  } finally {
    saving.value = false;
  }
}

async function onCopy() {
  let config = {};
  let shortcode = "";

  if (saving.value) return;

  const values = allConditions.value
    .map((group) => {
      return { data: toRaw(group.data || {}) };
    })
    .filter(Boolean);

  try {
    const res = await saveShortcodeSearchConditions(values);
    const {title, show_new, show_pending, show_sold}=currentConfigData.value;
    const encodeConfig = base64Encode(JSON.stringify({
      title,
      show_new,
      show_pending,
      show_sold
    }));
    config = {
      listing_filters: values,
      feature_listing_name: res,
      ...currentConfigData.value,
    };
    console.log("shortcode config: ", config);

    shortcode = `[lofty_idx_market_report feature_listing_name=${res} layout_config=${encodeConfig}]`;
    await copyCode(shortcode);
  } catch (err) {
    showToast("Failed to copy shortcode: " + err.message, { err: true });
  }
}

const cannotCopy = computed(() => {
  let count = 0;
  allConditions.value.forEach((item) => {
    item.requiredKey?.forEach((key) => {
      Array.isArray;
      let value = item.data[key];
      if (value) {
        if (isObject(value) && Object.values(value)?.length === 0) {
          count++;
        }
        if (Array.isArray(value) && value.length === 0) {
          count++;
        }
      }
    });
  });
  return count > 0;
});

</script>

<style lang="scss" scoped>
@use "@/styles/common/variables" as *;
@use "@/styles/common/mixins" as *;
.lofty-marketReport-container {
  display: flex;
  flex-direction: column;
  height: 100%;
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
      &[disabled],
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
  :deep(.listing-filter){
    .groups{
      .title{
        h3,
        .description{
          display: none;
        }
      }
      .group{
        border-bottom: 0;
      }
      .selected-criterias{
        margin-bottom: 0;
      }
      .add-group-btn{
        display: none;
      }
    }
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
    font-size: 12px;
    color: $gray-900;
  }
}

input[type="text"],
select {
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

textarea[name="meta-tags"] {
  background-color: $gray-100;
  color: $black;
  border: 1px solid $gray-100;
  padding: 12px;
  &:hover {
    border-color: $color-theme;
  }
}
</style>
