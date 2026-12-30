<template>
  <div class="lofty-meta-tag">
   <div class="meta-tag-title">
     <label>META TAGS</label>
     <Dropdown style="margin-left: auto" :menu-style="{padding: 0}" :right="0" trigger="hover" hide-arrow :fit-width="false">
       <span class="insert-variable">
         <span class="plus-icon">+</span>
         <span> Insert Variable</span>
       </span>
       <template #menu>
         <ul class="meta-tag-list">
           <li v-for="item in list" class="meta-tag-item" @click="insertVariable(item)">#{{item}}#</li>
         </ul>
       </template>
     </Dropdown>
   </div>

   <div class="meta-tag-content"
        ref="editorRich"
        :placeholder="placeholder"
        @keyup="inputFilter"
        @keydown="inputFilter"
        @click.stop="clickEditor"
        contenteditable
   ></div>
  </div>
</template>

<script setup>
import Dropdown from "@/components/dropdown/index.vue";
import http from '@/api/index.js';
import { throttle } from '@/util/index.js'
import { sanitizeMetaTagEditor } from '@/util/sanitize.js'
const { type, isShortCode } = defineProps({type: String, isShortCode: Boolean})

const list = ref([])
getList()
async function getList() {
  const res = await http.get(`/wp-plugin/seo/original-param`);
  list.value = res.data.common
  if (isShortCode) {
    list.value = list.value.filter(item => item !== 'Page Name')
  }
  if (type) {
    list.value = list.value.concat(res.data[type] || [])
  }
}
const model = defineModel()
const placeholder = computed(()=> '<meta name="description" content="" />')
const editorRich = useTemplateRef('editorRich')

function insertVariable(variable) {
  let value = variable;
  nextTick(() => {
    let editorEl = editorRich.value;
    if (!lastRange) {
      collapseToEnd();
    }
    let tagEl = document.createElement('span');
    tagEl.className = 'lofty-variable-tag';
    tagEl.setAttribute('contenteditable', 'false');
    // Built with DOM nodes: the variable name is text, not markup (VRP-1751). The serialized
    // result is the same as before, getValueString() still matches it.
    const closeEl = document.createElement('span');
    closeEl.className = 'lofty_iconfont lofty-icon-close';
    tagEl.append(document.createTextNode(value), closeEl, document.createTextNode('\u00a0'));
    if (!lastRange) {
      return;
    }
    lastRange.insertNode(tagEl);

    let currentSelection = window.getSelection();
    currentSelection.collapseToEnd();
    currentSelection.removeAllRanges();
    editorEl.blur();
    changeInputValue();
  })
}
function clickEditor(ev) {
  let currentSelection = window.getSelection();
  if (currentSelection.rangeCount <= 0) {
    return;
  }
  let currentRange = currentSelection.getRangeAt(0);
  let targetEl = ev.target
  let classList = targetEl.classList || null;
  if (classList && classList.contains('lofty-icon-close')) {
    // click close btn
    let parentNode = targetEl.parentNode;
    currentRange.selectNode(parentNode);
    currentRange.deleteContents();
    currentSelection.removeAllRanges();
    editorRich.value && editorRich.value.blur();
  } else if (classList && classList.contains('lofty-variable-tag')) {
    //disabled inserted variable to tag inside
    currentRange.selectNode(targetEl);
    currentRange.collapse(false);
    currentSelection.removeAllRanges();
    currentSelection.addRange(currentRange);
  }
  changeInputValue();
}
function collapseToEnd() {
  let currentRange = document.createRange();
  let currentSelection = window.getSelection();
  currentRange.selectNodeContents(editorRich.value);
  currentRange.collapse(false);
  currentSelection.removeAllRanges();
  currentSelection.addRange(currentRange);
  lastRange = saveSelection();
}
function saveSelection() {
  const sel = document.getSelection();
  if (sel.rangeCount <= 0) {
    return null;
  }
  return sel.getRangeAt(0);
}

function inputFilter(ev) {
  throttle(() => {
    if (ev.type === 'keyup') {
      changeInputValue();
    }
  })();
}
function changeInputValue() {
  lastRange = saveSelection();
  if (editorRich.value) {
    model.value = editorRich.value.innerHTML;
  }
}

function getValueString() {
  const textarea = document.createElement('textarea');
  textarea.innerHTML = editorRich.value.innerHTML;
  let result = textarea.value.replace(
      /<span class="lofty-variable-tag" contenteditable="false">(.*?)<span class="lofty_iconfont lofty-icon-close"><\/span>\s*<\/span>/g,
      (match, name) => `{${name}}`
  );
  result = result.replace(/<(?!meta\b|title\b|\/title\b|br\b|link\b)[^>]*>/gi, '');
  result = result.replace(/<br\s*\/?>/gi, '\n');
  return result
}

defineExpose({
  getValueString
})

let lastRange = null;
onMounted(() => {
  document.addEventListener('click', cleanRange);
})
function cleanRange() {
  lastRange = null;
}
watch(() => model.value, (html) => {
  editorRich.value.innerHTML = sanitizeMetaTagEditor(html);
}, {
  once: true
})
</script>
<style scoped lang="scss">
.meta-tag-title {
  display: flex;
  margin-bottom: 10px;
  label {
    font-size: 11px;
    color: $gray-800;
    font-weight: 500;
  }
  .insert-variable {
    color: $color-theme;
    cursor: pointer;
    &:hover {
      text-decoration: underline;
    }
    .plus-icon {
      position: relative;
      top: 2px;
      font-size: 1.2rem;
    }
  }
  .meta-tag-list {
    overflow: auto;
    max-height: 240px;
    min-width: 150px;
    max-width: 300%;
    padding: 10px 0;
    .meta-tag-item {
      padding: 0 10px;
      font-size: 14px;
      font-weight: 400;
      line-height: 40px;
      text-align: left;
      display: flex;
      justify-content: space-between;
      cursor: pointer;
      &:hover {
        background: $gray-100;
      }
    }
  }
}
.meta-tag-content {
  min-height: 160px;
  height: auto;
  color: #000;
  background-color: $gray-100;
  border: 1px solid $gray-100;
  padding: 12px;
  &:hover {
    border-color: $color-theme;
  }
  &:empty::before {
    content: attr(placeholder);
    color: #C6C8D1;
    font-size: 14px;
    cursor: text;
  }
}
</style>
<style lang="scss">
.lofty-variable-tag {
  height: 24px;
  line-height: 24px;
  border-radius: $radius-small;
  color: $color-theme;
  margin: 0 2px;
  padding: 0 8px;
  background: rgba(56, 88, 233, 0.04);
  display: inline-block;
  .lofty_iconfont {
    font-size: 12px;
    margin-left: 8px;
    cursor: pointer;
  }
}
</style>