<template>
  <div :class="['page-url', {readOnly: viewMode}]">
    <div v-if="!initialVal">Loading page url..</div>
    <template v-else>
      <span class="domain">{{ domain }} <span class="separator">/</span></span>
      <input type="text" v-model="model" :readonly="viewMode" class="suffix">
      <div class="action-btns">
        <template v-if="viewMode">
          <i v-if="canEdit" class="lofty_iconfont lofty-icon-edit font-16" @click="viewMode=false"></i>
          <i class="lofty_iconfont lofty-icon-website font-16" @click="openPage"></i>
        </template>
        <template v-else>
          <span class="btn" @click="cancel">
            <i class="lofty_iconfont lofty-icon-cancel_bold"></i>
          </span>
          <span class="btn" @click="confirm">
            <i class="lofty_iconfont lofty-icon-checked_bold"></i>
          </span>
        </template>
        <i class="lofty_iconfont lofty-icon-copy_02" @click="copyLink"></i>
      </div>
    </template>
  </div>
</template>

<script setup>
import {ref, watch} from 'vue';
import { useCopy } from '@/hooks/useCopy.js'

const {initialVal, pageConfig} = defineProps({
  initialVal: String,
  canEdit: {
    type: Boolean,
    default: true,
  },
  pageConfig: {
    type: Object,
    default: ()=> ({})
  }
})
const model=defineModel({default: ''})
const viewMode=ref(true)

const domain=computed(()=> {
  if(pageConfig.domain?.startsWith('http')) {
    return pageConfig.domain
  }
  // local dev
  if(['localhost', '127.0.0.1'].includes(location.hostname)) {
    return location.origin
  }
  return 'https://' + pageConfig.domain
})

watch(()=> initialVal, val=> {
  model.value=val
})

const cancel=()=> {
  viewMode.value=true
  model.value=initialVal
}
const confirm=()=> {
  viewMode.value=true
}
const openPage=()=> {
  window.open(`${domain.value}/${model.value}`, '_blank')
}
const { copyCode } = useCopy()
const copyLink = ()=>{
  copyCode(`${domain.value}/${model.value}`)
}
defineExpose({
  cancel,
  confirm
})
</script>

<style lang="scss" scoped>
.page-url {
  display: flex;
  align-items: center;
  gap: 15px;
  &.readOnly {
    input {
      background-color: $gray-100;
      border: 1px solid $gray-600;
      cursor: not-allowed;
    }
  }
}
.suffix {
  background-color: white;
}
.domain {
  color: $gray-700;
  font-size: 14px;
  white-space: nowrap;
}
.separator {
  color: #666;
}

%icon {
  display: inline-flex;
  justify-content: center;
  align-items: center;
  cursor: pointer;
}
.action-btns {
  display: flex;
  align-items: center;
  gap: 15px;
  > i {
    width: 24px;
    height: 24px;
    @extend %icon;
    &:hover {
      background-color: $color-theme-alpha-04;
      color: $color-theme;
    }
  }
  > span.btn {
    width: 40px;
    height: 40px;
    display: flex;
    justify-content: center;
    align-items: center;
    border: 1px solid $gray-300;
    cursor: pointer;
    > i {
      font-size: 12px !important;
      @extend %icon;
    }
    &:first-child {
      color: $alert-red;
    }
    &:last-child {
      color: $alert-green;
    }
  }
}

</style>