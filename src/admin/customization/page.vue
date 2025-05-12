<template>
  <div class="lofty-admin-container">
    <main class="main-content">
      <header>
        <h1>Customization</h1>
        <p class="description">Supports customized code injection and global style configuration, applied to all IDX Pages</p>
      </header>

      <div class="header">
        <h2>Configuration</h2>
        <template v-if="viewMode">
          <button class="btn btn-edit" @click.prevent="onEdit">Edit</button>
        </template>
        <template v-else>
          <div class="btn-group">
            <button class="btn" @click.prevent="onCancel">Cancel</button>
            <button :class="['btn btn-save', {'disable': disableSave}]" @click.prevent="onSave">{{saving ? 'Saving..' : 'Save Changes'}}</button>
          </div>
        </template>
      </div>

      <section class="configuration">
        <div class="form-groups">
          <div class="form-group">
            <div class="title">
              <div>add css to IDX stylesheet</div>
              <div>Add CSS overrides to all pages</div>
            </div>
            <textarea
                name="page-css"
                rows="7"
                maxlength="50000"
                v-model="pageCss"
                placeholder="Type something…"
                :readonly="viewMode"
            ></textarea>
          </div>

          <div class="form-group">
            <div class="title">
              <div>add code to idx content</div>
              <div>Add scripts and other HTML to all pages</div>
            </div>
            <textarea
                name="page-js"
                rows="7"
                maxlength="50000"
                v-model="pageJs"
                placeholder='Please enter the script tag code, eg:<script>console.log(1)</script>'
                :readonly="viewMode"
            ></textarea>
          </div>

          <div class="form-group">
            <div class="title">
              <div>add code to Page head</div>
              <div>Add meta, title, link, and script elements to the &lt;head&gt; tag of all idx pages.</div>
            </div>
            <textarea
                name="page-head-html"
                rows="7"
                maxlength="50000"
                v-model="pageHeadHtml"
                placeholder='Please enter the meta tag information, eg:<meta name="test name" content="test content">'
                :readonly="viewMode"
            ></textarea>
          </div>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup>
import { ref, onBeforeMount } from "vue";
import http from '@/api'
import {showToast} from "@/admin/ui/constant.js"

const viewMode=ref(true)
const pageCss=ref('')
const pageJs=ref('')
const pageHeadHtml=ref('')
const initialData=ref({})

const saving=ref(false)
const disableSave=computed(()=> {
  const {custom_css, custom_js, custom_html}=initialData.value
  const noChange=custom_css === pageCss.value
      && custom_js === pageJs.value
      && custom_html === pageHeadHtml.value
  return noChange || saving.value
})

async function onSave(){
  if(disableSave.value) return
  if(pageHeadHtml.value) {
    filterHeadHtmlContent()
  }
  const config={
    custom_css: pageCss.value,
    custom_js: pageJs.value,
    custom_html: pageHeadHtml.value
  }
  // console.log('save custom data: ', config)
  saving.value=true
  try {
    const resp = await http.post('/set-custom-data', {
      action: 'lofty_idx_customization',
      data: {config}
    })
    initialData.value=config
    showToast('Save succeed');
    // when saved, enter view mode
    viewMode.value=true
  } catch (err) {
    showToast('Save failed. Please try again', {err: true})
  }
  saving.value=false
}

function filterHeadHtmlContent() {
  const result = [];
  const regex = /<(meta|title|script|link)\b[^>]*>([\s\S]*?<\/\1>)?|<(meta|link)\b[^>]*\/?>/gi;
  let match;
  while ((match = regex.exec(pageHeadHtml.value)) !== null) {
    result.push(match[0]);
  }
  pageHeadHtml.value = result.join('\n');

}
function onEdit(){
  viewMode.value=false
}
function onCancel(){
  viewMode.value=true
  // reset initial values
  const {custom_css, custom_js, custom_html}=initialData.value
  pageCss.value=custom_css
  pageJs.value=custom_js
  pageHeadHtml.value=custom_html
}

onBeforeMount(async () => {
  try {
    const resp = await http.get('/get-custom-data', {
      action: 'lofty_idx_customization'
    })
    const data=resp.data
    initialData.value=data
    pageCss.value=data.custom_css
    pageJs.value=data.custom_js
    pageHeadHtml.value=data.custom_html
  } catch (err) {
    showToast('Error fetch custom data:' + err.message, {err: true})
  }
})
</script>

<style lang="scss" scoped>

@use "@/styles/common/variables" as *;
@use "@/styles/common/mixins" as *;

.lofty-admin-container {
  display: flex;
  gap: 20px;
  max-height: 100vh;
  padding-top: 20px;

  .main-content {
    flex: 1;
    padding-right: 20px;
  }
}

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
  .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 8px;
    color: $color-theme;
    background-color: transparent;
    outline: none;
    border: none;
    cursor: pointer;
  }
  .btn-save, .btn-edit {
    padding: 8px 16px;
    background-color: $color-theme;
    color: $white;
    border-radius: $radius-small;
    &:hover {
      background-color: $color-theme-darker-10;
    }
    &.disable {
      opacity: 0.5;
      cursor: not-allowed;
    }
  }

  .btn-group {
    display: flex;
    column-gap: 10px;
    align-items: center;
  }
}
.configuration {
    background: white;
    height: calc(100vh - 300px);
    overflow: auto;
}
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
  > .title {
    display: flex;
    align-items: center;
    column-gap: 15px;
    text-transform: uppercase;
    @include heading-s;
    div:first-child {
      font-weight: 500;
      color: $gray-900;
    }
    div:last-child {
      color: $gray-600;
    }
  }

  // textarea {
  //   background-color: #fff;
  //   color: $black;
  //   border: 1px solid $gray-600;
  //   padding: 12px;
  //   @include body-md;
  //   min-height: 220px;
  //   &:hover {
  //     border-color: $color-theme;
  //   }
  //   &::placeholder {
  //     color: $gray-400;
  //   }
  //   &:read-only {
  //     cursor: default;
  //     background-color: $gray-100;
  //     border: 1px solid $gray-300;
  //     color: $gray-600;
  //   }
  // }
}
</style>