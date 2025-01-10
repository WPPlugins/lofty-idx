<template>
  <div class="group">
    <div class="header">
      <div class="title">
        <h3>{{ title }}</h3>
        <span class="description">{{ groupDescription }}</span>
        <Dropdown
            top="30"
            left="0"
            :hideArrow="true"
            :fit-width="false"
            class="criteria-dropdown"
            :menu-style="{padding: '0'}"
            :click-menu-close="false"
            border-hover-color="#3858E9"
            border-radius="2px"
            @toggle="onToggleDropdown"
        >
          <div class="add-criteria-btn">
            <span class="plus-icon">+</span><span class="btn-name">Add Criteria</span>
          </div>
          <template #menu>
            <div class="select-with-search">
              <div class="search-input">
                <input
                    ref="searchInput"
                    type="text"
                    v-model="searchText"
                    placeholder="Search commands and settings"
                />
                <IconSearch />
              </div>

              <div v-if="filteredCriterias.length > 0" class="criteria-list">
                <label v-for="item of filteredCriterias" class="criteria-item">
                  <Checkbox
                      class="check-criteria"
                      :model-value="isKeyChecked(item.name)"
                      :as-normal="true"
                      :disabled="hasRequired(item.name)"
                      @update:model-value="checked=> onChangeCheckedCriteria(item.name, checked)"
                  >
                    <span style="margin-left: 8px; flex: 1;">{{ item.label }}</span>
                  </Checkbox>
                </label>
              </div>
              <div v-else class="criteria-list empty-list">
                {{ loadingCriteriaList ? 'Loading..' : 'No result'}}
              </div>
            </div>
          </template>
        </Dropdown>
      </div>
      <div class="actions">
        <span class="listing-count">
          Listings Selected: {{ loadingCount ? 'loading..' : formatListingCount }}
        </span>
        <span class="delete-group-btn" @click="removeGroup(index)">
          <IconTrash/>
        </span>
      </div>
    </div>

    <div class="selected-criterias" v-if="checkedCriterias.length > 0">
      <div class="filter-item" v-for="item in checkedCriterias" :key="item.name">
        <label>{{item.label}}<span v-if="hasRequired(item.name)">*</span></label>
        <div class="filter-item-control">
          <component
           :key="item.name"
            :initial-condition="conditions[item.name]"
            @update:condition="updateCondition(item.name, $event)"
            :is="components[item.inputType]"
            class="lofty-filter-block"
            :fit-width="false"
            :config="item"
            :show-default-label="true"
          >
          </component>
          <IconClose @click="removeCriteria(item.name)" v-if="!hasRequired(item.name)" />
          <span class="clear-icon" v-else></span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import numberFormat from '@/common/format/number-format';
import {ref, computed, onMounted, onUpdated, watch, watchEffect, nextTick, reactive, toRaw, inject} from 'vue';
import {v4 as uuid} from 'uuid'
import http from '@/api/index.js';
import Dropdown from "@/components/dropdown/index.vue";
import {IconTrash, IconClose, IconSearch} from "@/admin/icons/index.js";
import components from './components/index.js';
import {deepCompare} from '@/admin/utils.js'
import Checkbox from "@/admin/common/components/checkBox.vue";

const props = defineProps({
  index: Number,
  allCriterias: Array,
  criterias: {
    type: Object,
    // required: true,
    default: ()=> ({})
  },
  count: {
    type: Number,
    default: 0
  },
  orderKeys: {
    type: Array,
    default: []
  },
  removeGroup: Function,
  loadingCriteriaList: Boolean,
  siteConfig: {
    type: Object,
    default: ()=> ({})
  },
  isSold: {
    type: Boolean,
    default: false
  },
  countUrl: String,
  isMarketReport: {
    type: Boolean,
    default: false
  }
});
const allConditions=inject('allConditions')

const title = computed(() => `Group #${props.index + 1}`)

const groupDescription = computed(() => {
  let map = {
    0: "first",
    1: "second",
    2: "last",
  };
  return `Display these listings ${map[props.index]}`;
});


const countListing = ref(props.count)

// current condition config for each filter item
const conditions=ref(props.criterias)

// order keys
const orderKeys=ref(props.orderKeys)

const searchText = ref('')
const searchInput = ref(null)

const requiredKey = computed(()=>{
  return allConditions.value?.[props.index]?.requiredKey || []
})

const checkedCriterias = computed(()=> {
  // consider each condition's order
  const filtered_conditions=props.allCriterias.filter(c => conditions.value.hasOwnProperty(c.name.toLowerCase()) || conditions.value.hasOwnProperty(c.name))
  return filtered_conditions.sort((a, b)=> {
    const idx_a=orderKeys.value.indexOf(a.name)
    const idx_b=orderKeys.value.indexOf(b.name)
    return idx_a - idx_b
  })
})

const isKeyChecked=(key)=> (conditions.value || {}).hasOwnProperty(key)

const onChangeCheckedCriteria = (name, checked)=> {
  console.log(`group ${props.index} checked conditions changed: `, name, checked)
  if(checked){
    const item=props.allCriterias.find(c => c.name === name)
    // todo: based on item inputType/dataType to set initial value
    let initVal={}
    if(['inputBox','text','checkBox'].includes(item.inputType)){
      initVal=''  // min-max
    }
    if(['multiSelect', 'singleSelect', 'keyWord'].includes(item.inputType)){
      initVal=[]
    }
    updateCondition(name, initVal)
    // check if name in keys, otherwise may push multiple times
    if(!orderKeys.value.includes(name)){
      orderKeys.value.push(name)
    }
  } else {
    removeCriteria(name)
  }
}

const filteredCriterias = computed(() =>
    props.allCriterias.filter((item) => {
      const search = searchText.value.toLowerCase()
      return item.label.toLowerCase().includes(search) || item.name.toLowerCase().includes(search)
    })
)

// when props change, update refs
watch(()=> props, val=> {
  console.log('filter group props: ', val)
  conditions.value = val.criterias;
  countListing.value = val.count;
  orderKeys.value = val.orderKeys
}, {deep: true})

const updateCondition=(name, value)=> {
  const newValue=toRaw(value);
  console.log(`group-${props.index} set condition: `, name, newValue);
  if(!deepCompare(toRaw(conditions.value[name]), newValue)){
    conditions.value={...conditions.value, [name]: newValue}
  }
}

function removeCriteria(name){
  const { [name]: _, ...rest } = conditions.value;
  conditions.value={...rest}

  const idx=orderKeys.value.indexOf(name)
  if(idx > -1){
    orderKeys.value.splice(idx, 1)
  }
}

async function onToggleDropdown(open){
  if(!open){
    searchText.value = ''
  } else {
    // focus input
    await nextTick()
    searchInput.value?.focus()
  }
}

const loadingCount=ref(false)

function getTimezoneOffsetString() {
  const date = new Date();
  const offsetMinutes = date.getTimezoneOffset();
  const sign = offsetMinutes > 0 ? '-' : '+';
  const absOffsetMinutes = Math.abs(offsetMinutes);
  const hours = String(Math.floor(absOffsetMinutes / 60)).padStart(2, '0');
  const minutes = String(absOffsetMinutes % 60).padStart(2, '0');
  return `GMT${sign}${hours}${minutes}`;
}
async function getListingCount(){
  const rawData=toRaw(conditions.value);
  const params={
    id: props.siteConfig?.id || '',
    values: [{
      data: rawData,
      // uiConfig: {},
      onlyId: uuid()
    }],
    timezone: getTimezoneOffsetString()
  }
  if(!props.isMarketReport){
      if(!props.isSold){
        Object.assign(params, {
          name: 'All Listings',
          sort: 'RELEVANCE',
          listingType: 1,
        })
      } else {
        Object.assign(params, {
          name: 'Sold Listings',
          sort: 'SOLD_DATE_DESC',
          listingType: 4,
        })
      }
  }
  loadingCount.value=true
  try {
    const url = props.countUrl || '/wp-plugin/admin/listing-search/searchCondition/listing-counts'
    const response = await http.post(url, {
      data: params
    });
    if (response?.status?.code !== 0) {
      throw new Error(`HTTP error! status: ${response?.status?.msg}`);
    }
    countListing.value = response.data;
  } catch (error) {
    console.error('Error fetching search conditions:', error);
  } finally {
    loadingCount.value=false
  }
}

onMounted(getListingCount)

watch(conditions, async (newConds, oldConds)=> {
  const newRawConds=toRaw(newConds)
  const oldRawConds=toRaw(oldConds)
  console.log('diff conds: ', newRawConds, oldRawConds)

  // sync group conditions
  allConditions.value.splice(props.index, 1, {
    data: conditions.value,
    listingCount: countListing.value,
    orderKeys: orderKeys.value,
    requiredKey: allConditions.value[props.index]?.requiredKey || []
  })

  await getListingCount()
}, {deep: true})

watch(countListing, (val)=> {
  console.log('count change: ', val)
  const cur=allConditions.value[props.index]
  cur.listingCount=val
})

const formatListingCount =computed(()=> {
  return numberFormat(countListing.value) || 0
})

function hasRequired(key){
  return requiredKey.value?.includes(key)
}


</script>

<style lang="scss" scoped>
@use '@/styles/common/variables' as *;
@use '@/styles/common/mixins' as *;

.group {
  border-bottom: 1px solid $gray-100;
  &:not(:first-of-type) {
    margin-top: 20px;
  }
  .header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    .title {
      display: flex;
      align-items: center;
      gap: 1rem;

      h3 {
        font-size: 14px;
        font-weight: bold;
        line-height: 24px;
        color: $gray-800;
        margin: 0;
      }

      .description {
        color: $gray-700;
      }
    }

    .actions {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 14px;
      .listings-count {
        font-size: 14px;
      }

      .delete-group-btn {
        display: grid;
        place-items: center;
        width: 24px;
        height: 24px;
        cursor: pointer;
        &:hover{
          color: $color-theme;
          background-color: $color-theme-alpha-08;
        }
        svg {
          width: 16px;
          height: 16px;
        }
      }
    }
  }

  .criteria-dropdown{
    position: relative;
  }
  :deep(.search-input) {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 16px;
    height: 60px;
    > input {
      border: none;
      padding-left: 0;
      padding-right: 0;
      flex: 1;
      color: $gray-600;
      &::placeholder {
        color: $gray-600;
      }
      &:focus {
        outline: none;
        box-shadow: none;
      }
    }
  }
  :deep(.criteria-list) {
    width: 288px;
    max-height: 216px;
    overflow: auto;
  }
  :deep(.criteria-item) {
    box-sizing: border-box;
    width: 100%;
    height: 40px;
    padding: 12px 16px;
    display: flex;
    align-items: center;
    cursor: pointer;
    &:hover {
      background-color: #eee;
    }
    .check-criteria {
      width: 100%;
    }
  }
  :deep(.empty-list) {
    //width: max-content;
    display: flex;
    place-content: center;
    color: $gray-600;
  }
  :deep(.add-criteria-btn) {
    color: #2563eb;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    cursor: pointer;
    @include body-md;
    &:hover {
      color: darken(#2563eb, 10%);
      .btn-name {
        text-decoration: underline;
      }
    }
    .plus-icon {
      position: relative;
      top: -2px;
      font-size: 1.2rem;
    }
  }
  .selected-criterias {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 20px;
    .filter-item {
      label {
        display: block;
        font-size: 11px;
        font-weight: 500;
        color: $gray-800;
        margin-bottom: 8px;
        text-transform: uppercase;
        > span {
          color: #CC1818;
          margin-left: 3px;
        }
      }
      .filter-item-control {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        column-gap: 10px;
        > :first-child {
          box-sizing: border-box;
          width: 100%;
          //height: 40px;
        }
        .clear-icon {
          width: 20px;
          height: 20px;
          fill: #ef4444;
          cursor: pointer;
          flex-shrink: 0;
        }
      }
    }
  }
}
</style>