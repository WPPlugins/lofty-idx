<template>
  <div class="listing-filter">
    <div class="header">
      <div class="left-side">
        <h2>{{ title }}</h2>
        <Tooltip>
          <template #trigger>
            <IconQuestion class="icon-mark" />
          </template>
          <template #content>
            {{tip}}
          </template>
        </Tooltip>
      </div>
      <SortGroup v-if="!config.isMarketReport" :options="sortOptions" :defaultSort="defaultSort" @change="changeSortCondition"/>
      <span :class="['btn-expand-groups', {expand: expandGroups}]" @click="expandGroups = !expandGroups">
        <IconArrowUp />
      </span>
    </div>

    <div class="groups" v-show="expandGroups">
      <filter-group
          v-for="(group, idx) in groups"
          :key="idx"
          :index="idx"
          :criterias="group.criterias"
          :count="group.count"
          :order-keys="group.orderKeys"
          :remove-group="removeGroup"
          :all-criterias="criteriaList"
          :loading-criteria-list="loading"
          :site-config="siteConfig"
          :is-sold="isSold"
          :isMarketReport="config.isMarketReport"
          :count-url="config.listingCountUrl"
      />
      <button @click="addGroup" :class="['add-group-btn', {disable: disableAddGroup}]">
        <span style="position: relative; top: -2px; font-size: 1.2rem; ">+</span><span>Add a New Group</span>
      </button>
    </div>
  </div>
</template>

<script setup>
import {ref, computed, onMounted, inject} from 'vue';
import http from '@/api/index.js';
import FilterGroup from "./FilterGroup.vue";
import {IconQuestion, IconArrowUp} from '@/admin/icons/index.js'
import Tooltip from '@/admin/ui/tooltip.vue'
import SortGroup from "./SortGroup.vue";

const { siteConfig, maxGroupNumber, isSold, config } = defineProps({
  siteConfig: {
    type: Object,
    default: () => ({}),
  },
  maxGroupNumber: {
    type: Number,
    default: 3,
  },
  isSold: {
    type: Boolean,
    default: false,
  },
  config: {
    type: Object,
    default: () => {
      return {};
    },
  },
});

const allCriterias = ref({});
const loading=ref(false)

// each group's conditions
const allConditions = inject('allConditions')
const excludeFields = inject('listingFilterExcludeFields')
const listingFilterLabelMap = inject('listingFilterLabelMap')

const expandGroups = ref(true)

const sortCondition = ref("RELEVANCE");
const sortOptions = ref([]);

const defaultSort = computed(() => {
  return siteConfig.sort || sortOptions.value[0]?.value || null;
});

const title = computed(() => {
  return config.title || "Listings";
});

const tip = computed(() => {
  return (
    config.tip ||
    "Generate and present a dynamic IDX and comprehensive Market Report on the dedicated platform, improving market transparency and attracting investor attention to fuel business opportunities."
  );
});

// group related
const groups = computed(() => {
  return allConditions.value.map(c=> {
    return {
      criterias: c.data || {},
      count: c.listingCount || 0,
      orderKeys: c.orderKeys || [],
      requiredKeys: c.requiredKeys || []
    }
  })
})
const disableAddGroup = computed(() => allConditions.value.length >= maxGroupNumber)

const addGroup = () => {
  if (disableAddGroup.value) return;
  allConditions.value.push({
    data: {},
    listingCount: 0,
    orderKeys: []
  });
};

const criteriaList=computed(()=> {
  const criterias = (allCriterias.value || {})?.conditions || []
  // excludeFields maybe undefined
  const filteredList = criterias.filter(v=> !excludeFields?.value?.includes(v.name))
  if(listingFilterLabelMap){
    return filteredList.map(v=> {
      if(v.name in listingFilterLabelMap.value){
        return {...v, label: listingFilterLabelMap.value[v.name]}
      }
      return v
    })
  }
  return filteredList
})
const emits = defineEmits(['ready'])
// apis
async function getAllCriteriaList() {
  try {
    loading.value = true
    const listingType=isSold ? 4 : 1
    const url = config.criteriaUrl || `/wp-plugin/admin/listing-search/searchCondition/conditionsAndSorts?listingType=${listingType}`
    const response = await http.get(url);
    if (response?.status?.code !== 0) {
      throw new Error(`HTTP error! status: ${response?.status?.msg}`);
    } else {
      let dateFields = [];
      response.data.conditions.forEach(item => {
        if(item.inputType === 'inputBox' && item.dataType === 'date') {
          dateFields.push(item.name)
        }
      })
      emits('ready', dateFields);
      allCriterias.value = response.data;
      sortOptions.value = response.data.sorts;
      clearDirtyData();
    }
  } catch (error) {
    console.error('Error fetching all criterias:', error);
  } finally {
    loading.value = false
  }
}

function clearDirtyData() {
  setTimeout(()=>{
    // 过滤脏数据，data里面可能有不存在的key
    allConditions.value.forEach(group => {
      const deleteKeys = Object.keys(group.data).filter(key => !allCriterias.value.conditions.some(k => key === k.name))
      deleteKeys.forEach(key => {
        delete group.data[key]
      })
    })
  }, 1500)
}
const changeSortCondition = (val) =>{
  sortCondition.value = val;
}
const removeGroup = (idx) => {
  allConditions.value.splice(idx, 1);
}

onMounted(getAllCriteriaList)

defineExpose({
  sortCondition
})
</script>

<style lang="scss" scoped>

.listing-filter {
  border-top: 1px solid $gray-100;
  padding: 20px;

  .header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    > .left-side {
      display: flex;
      align-items: center;
      column-gap: 5px;
      flex: 1;
      h2 {
        font-size: 14px;
        font-weight: bold;
        line-height: 24px;
        color: $gray-800;
        margin: 0;
      }
      .lofty-tooltip-wrapper{
        height: 16px;
        :deep(svg){
          path {
            fill: $gray-400;
            &:hover{
              fill: $gray-600;
            }
          }  
        }
      }
      > svg {
        position: relative;
        top: -2px;
        cursor: pointer;
      }
    }

    .btn-expand-groups {
      display: grid;
      place-items: center;
      width: 20px;
      height: 20px;
      cursor: pointer;
      transition: all 0.3s ease-in-out;
      border-radius: $radius-round;
      background-color: $color-theme-alpha-08;
      transform: rotate(180deg);
      &.expand {
        transform: rotate(0deg);
      }
      &:hover{
        color: white;
        background-color: $color-theme;
        svg {
          fill: white;
        }
      }
      svg {
        fill: #3858E9;
      }
    }

  }

  .groups {
    position: relative;
    margin-top: 20px;
    .add-group-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      column-gap: 3px;
      width: 100%;
      height: 40px;
      cursor: pointer;
      padding: 8px;
      border: 1px dashed $color-theme;
      color: $color-theme;
      background-color: white;
      border-radius: $radius-small;
      transition: background-color 0.2s;
      @include body-md;
      &:hover {
        background-color: $color-theme-alpha-04;
      }
      &.disable {
        cursor: not-allowed;
        opacity: 0.5;
      }
    }
  }
}
</style>