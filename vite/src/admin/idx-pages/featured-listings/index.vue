<template>
  <div class="lofty-featuredListings-container">
    <header>
      <h1>Featured Listings</h1>
      <p class="description">
        Create and display a curated selection of featured properties on IDX
        pages, enhancing property visibility and driving engagement to boost
        lead generation.
      </p>
    </header>

    <div class="header">
      <h2>Configuration</h2>
      <button
        :class="['btn-save', { disable: disableSave }]"
        @click.prevent="onSave"
      >
        {{ saving ? "Saving.." : "Save" }}
      </button>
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
          />
        </div>

        <div class="form-group">
          <label>PAGE URL</label>
          <div class="url-input">
            <div v-if="fetching">Loading page url..</div>
            <template v-else>
              <span class="domain">{{ domain }}</span>
              <span class="separator">/</span>
              <input
                type="text"
                :value="pageConfig.uri"
                readonly
                class="page-url-suffix"
              />
            </template>
          </div>
        </div>

        <div class="form-group">
          <label>META TAGS</label>
          <textarea
            name="meta-tags"
            rows="7"
            maxlength="1000"
            v-model="pageConfig.metaTag"
            :placeholder="metaTagPlaceholder"
            :readonly="readonlyMode"
          ></textarea>
        </div>
      </div>

      <ListingFilter :site-config="pageConfig" />
      <StyleConfig
        :config="pageConfig.styleConfig"
        @update="updateStyleConfig"
      ></StyleConfig>
      <Loading :loading="fetching" />
    </section>
  </div>
</template>

<script setup>
import {
  onMounted,
  onBeforeMount,
  ref,
  watch,
  watchEffect,
  provide,
  toRaw,
  useTemplateRef,
} from "vue";
import http from "@/api";
import ListingFilter from "@/admin/common/ListingFilter.vue";
import StyleConfig from "./styleConfig.vue";
import { v4 as uuid } from "uuid";
import { mergeDefaults } from "@/admin/utils.js";
import Select from "@/admin/common/components/singleSelect.vue";
import Loading from "@/admin/ui/loading.vue";
import { showToast } from "@/admin/ui/constant.js";

const allConditions = ref([]); // [{gp-1-conds}, {gp-2-conds}]
provide("allConditions", allConditions);

const pageInfo = ref({});
const pageConfig = ref({});

const domain = computed(() => {
  if (pageConfig.value.domain?.startsWith("http"))
    return pageConfig.value.domain;
  return "https://" + (pageConfig.value.domain || "");
});
const metaTagPlaceholder = computed(
  () => '<meta name="description" content="" />'
);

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
    pageInfo.value = data;
    const defaultConfig = {
      pageName: "Featured Listings Page",
      uri: "feature-listing", // fixed value
      layout: "map-grid", // map, map-grid
      metaTag: "",
    };
    const config = mergeDefaults(
      {
        ...pluginPage,
        id: featureListingId,
        name: featureListingName,
        styleConfig: pageConfigMap,
      },
      defaultConfig,
      { overrideEmpty: true }
    );
    pageConfig.value = config;

    // initial listing values
    allConditions.value = featuredListingValue;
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
    console.error("Error fetching page info:", error.message);
    showToast("Error fetching page info:" + error.message, { err: true });
  } finally {
    fetching.value = false;
  }
});

const saving = ref(false);
const disableSave = computed(() => {
  return !pageConfig.value?.id || !pageConfig.value?.pageName || saving.value;
});
const readonlyMode = computed(() => {
  return fetching.value || saving.value;
});

async function savePageConfig() {
  const { pageName, metaTag, layout } = pageConfig.value;
  const response = await http.post(
    `/wp-plugin/admin/common/page/setting/update`,
    {
      data: {
        type: "featured_listing",
        pageName,
        metaTag,
        layout,
      },
    }
  );
  if (response?.status?.code !== 0) {
    throw new Error(response?.status?.msg);
  }
  // response.data is bool
  if (response.data) {
    pageConfig.value = { ...pageConfig.value, pageName, metaTag, layout };
  }
}
async function saveListingFilters() {
  const values = allConditions.value
    .map((group) => {
      const rawData = toRaw(group);
      return {
        data: rawData.data || {},
        // uiConfig: {},
        onlyId: uuid(),
      };
    })
    .filter(Boolean);
  const params = {
    id: pageConfig.value.id,
    name: pageConfig.value.name,
    sort: "RELEVANCE",
    listingType: 1,
    values,
  };
  // console.log('save page params: ', params)
  const response = await http.post(
    `/wp-plugin/admin/listing-search/searchCondition/saveOrUpdate`,
    {
      data: params,
    }
  );
  if (response?.status?.code !== 0) {
    throw new Error(response?.status?.msg);
  }
}
let styleData = ref({});
function updateStyleConfig(styleConfigData) {
  styleData.value = styleConfigData;
}

async function saveStyleConfig() {
  const response = await http.post(
    `/wp-plugin/admin/common/page/page-config/update/FEATURED_LISTING`,
    {
      data: {
        ...styleData.value,
      },
    }
  );
  if (response?.status?.code !== 0) {
    throw new Error(response?.status?.msg);
  }
  if (response.data) {
    pageConfig.value.styleConfig = response.data?.pageConfigMap || {};
  }
}

async function onSave() {
  if (disableSave.value) return;
  try {
    saving.value = true;
    let ps = [savePageConfig(), saveListingFilters()];
    if (Object.keys(styleData.value).length > 0) {
      ps.push(saveStyleConfig());
    }
    await Promise.all(ps);
    showToast("Saved Successfully");
  } catch (err) {
    console.error("Error save page:", err);
    showToast("Save failed. Please try again.", { duration: 3000, err: true });
  } finally {
    saving.value = false;
  }
}
</script>

<style lang="scss" scoped>
@use "@/styles/common/variables" as *;
@use "@/styles/common/mixins" as *;
.lofty-featuredListings-container {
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

.layout-group {
  width: 100%;
  max-width: 100% !important;
  padding: 5px 12px !important;
}
</style>
