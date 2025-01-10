<template>
  <div class="lofty-multi-filter is-mobile-filter">
    <div v-if="isQuickSearch" class="lofty-mobile-quick-search">
        <component v-for="item in mobileConfigs" :key="item.name" v-model="condition[item.name]"
                   :is="components[item.inputType]"
                   :config="item"
                   :uiConfig="uiConfig" showDefaultLabel></component>
    </div>
    <div v-else class="lofty-mobile-filter" @click="showDrawer=true">Filters</div>
    <Drawer v-model="showDrawer" title="FILTERS">
      <p class="lofty-mobile-filter-reset">
        <span class="lofty-more-filter-count">{{ mobileFilterCount }} Filters Applied</span>
        <span @click="clearMobileFilters">
             <i class="lofty_iconfont icon-reset"></i><span> Clear</span>
          </span>
      </p>
      <div class="lofty-mobile-filter-content">
        <div class="lofty-condition-group" v-for="group in mobileConfigs" :key="group.name">
          <p class="lofty-group-name">{{group.nameText}}</p>
          <div class="lofty-group-wrapper">
            <div v-for="item in group.conditions" class="lofty-condition-label-input">
              <p class="lofty-condition-label"><span>{{ item.label }}</span></p>
              <component v-model="condition[item.name]"
                         :is="components[item.inputType]"
                         :config="item"
                         :uiConfig="uiConfig" isMobile></component>
            </div>
          </div>
        </div>
      </div>
      <div class="lofty-mobile-search-wrapper">
<!--        <div class="lofty-mobile-search-btn lofty-btn" @click="saveSearch">-->
<!--          <i class="lofty_iconfont icon-heart"></i>-->
<!--          Save Search-->
<!--        </div>-->
        <div class="lofty-mobile-search-btn more-search lofty-btn" @click="showDrawer = false">
          <i class="lofty_iconfont icon-house_02"></i>
          {{countFormat || 0}} Properties
        </div>
      </div>
    </Drawer>
  </div>
</template>

<script setup>
import components from "@/components/search-bar/index.js";
import Drawer from "@/components/drawer/index.vue";
import { isValidValue } from "@/components/search-bar/util.js";
import numberFormat from "@/common/format/number-format.js";
const {
  mobileConfigs,
  condition,
  counts,
  uiConfig,
  isQuickSearch
} = defineProps({
  mobileConfigs: Array,
  condition: Object,
  uiConfig: Object,
  isQuickSearch: Boolean,
  counts: [Number, String]
})
const showDrawer = ref(false)
const emits = defineEmits(["saveSearch"])
function clearMobileFilters() {
  for(let key in condition) {
    if(key !== 'location') {
      delete condition[key]
    }
  }
}

function saveSearch() {
  emits('saveSearch')
}

const mobileConfigsKeys = computed(()=>{
  let set = new Set()
  mobileConfigs.forEach(group => {
    group.conditions.forEach(item => {
      set.add(item.name)
    })
  })
  return set
})

const countFormat = computed(() => {
  return numberFormat(counts || 0, true, 1)
})

const mobileFilterCount = computed(()=>{
  let count = 0
  for(let key in condition) {
    const val = condition[key]
    if(isValidValue(val) && mobileConfigsKeys.value.has(key)) {
      count++
      if(typeof val === 'string') {  // if '1,2'; so count++ again
        const parts = val.split(',');
        if(parts.length === 2 && parts.every(str => !!str)) {
          count++
        }
      }
    }
  }
  return count
})
</script>
<style lang="scss">
.lofty-mobile-filter-content {
  padding: 0 15px 130px;
  max-height: calc(100% - 60px);
  overflow-y: auto;
  .lofty-condition-group {
    .lofty-multi-select-box,.lofty-single-select-box, .lofty-keyword .lofty-keyword-input {
      margin-right: 0;
    }
    .lofty-group-name {
      font-size: 18px;
      font-weight: bold;
    }
  }
}
.lofty-mobile-search-wrapper {
  width: 100%;
  position: absolute;
  height: 60px;
  bottom: 0;
  z-index: 20;
  background: #fff;
  padding: 10px;
  transform: translateZ(2px);
  display: flex;
  gap: 10px;
  .lofty-mobile-search-btn {
    flex: 1;
  }
}
.lofty-mobile-quick-search {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  .lofty-dropdown {
    flex: none!important;
    position: static !important;
    padding: 8px;
    .menu.w-100 {
      width: 350px;
    }
  }
}
.is-mobile-filter {
  .lofty-multi-select-box, .lofty-single-select-box, .lofty-keyword .lofty-keyword-input {
    margin-right: 0;
  }
  .lofty-condition-group .lofty-group-wrapper .lofty-condition-label-input .lofty-text {
    width: 100%;
  }
  .lofty-condition-label-input {
    margin-bottom: 10px;
  }
}
</style>