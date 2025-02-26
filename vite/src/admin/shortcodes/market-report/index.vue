<template>
  <PageLayout title="Market Report" description="Generate and configure the shortcode of Market Report, then create a new WordPress Page and insert the shortcode into it, improving market transparency and attracting investor attention to fuel business opportunities.">
    <template #button>
      <span v-if="copied">Copied!</span>
      <button v-else :class="['btn-save', { disable: saving || cannotCopy }]" @click.prevent="onCopy">
        Copy to clipboard
      </button>
    </template>
    <MetaTags class="market-form-groups" ref="metaTags" v-model="metaTagHtml" type="marketReport"/>
    <ListingFilter class="market-report-short-code" :maxGroupNumber="1" :config="listingConfig" />
    <ReportConfig @update="updateConfig" />
  </PageLayout>
</template>

<script setup>
import { ref, provide, toRaw, useTemplateRef, computed } from "vue";
import http from "@/api";
import ListingFilter from "@/admin/common/ListingFilter.vue";
import ReportConfig from "./report-config.vue";
import { base64Encode } from "@/admin/utils.js";
import { showToast } from "@/admin/ui/constant.js";
import { useCopy } from "@/hooks/useCopy.js";
import {isObject} from '@/util/index.js'
import MetaTags from "@/admin/common/MetaTags.vue";
import PageLayout from "@/admin/common/PageLayout.vue";

const listingConfig = {
  title: "Market Criteria",
  tip: "Define the criteria used to generate the market report",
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
const metaTagHtml = ref('')
const metaTagsRef = useTemplateRef('metaTags')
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
  let shortcode = "";
  if (saving.value) return;
  const values = allConditions.value
    .map((group) => {
      return { data: toRaw(group.data || {}) };
    }).filter(Boolean);
  let location = []
  if(values[0]?.data.location) {
    Object.values(values[0]?.data.location).forEach(list => {
      location = location.concat(list);
    })
  }
  try {
    const res = await saveShortcodeSearchConditions(values);
    const {title, show_new, show_pending, show_sold}=currentConfigData.value;
    const encodeConfig = base64Encode(JSON.stringify({
      title,
      show_new,
      show_pending,
      show_sold,
      meta: metaTagsRef.value.getValueString(),
      location: location.join(',')
    }));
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
<style lang="scss">
.market-form-groups {
  padding: 22px 20px 20px;
  .meta-tag-content {
    margin-top: 8px;
  }
}
.market-report-short-code {
  padding-bottom: 0!important;
  .group {
    border-bottom: none !important;
    .header {
      .title {
        h3 {
          display: none !important;
        }
        .description {
          display: none !important;
        }
      }
    }
  }
  button.add-group-btn.disable {
    display: none !important;
  }
}
</style>
