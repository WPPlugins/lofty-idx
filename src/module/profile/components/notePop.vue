<template>
  <pop ref="popRef" :on-close="onClose" :allowClose="false">
    <div class="note-pop-container">
      <div class="note-title">
        MY NOTES
        <i class="lofty_iconfont lofty-icon-close" @click="close"></i>
      </div>
      <div class="note-pop-content">
        <div class="house-info">
          <img v-if="house.previewPicture" :src="resizeImg(house.previewPicture, THUMB_IMG_WIDTH)" loading="lazy" :alt="house.address">
          <img v-else :src="noImg" loading="lazy" :alt="house.address">
          <div v-for="tag in house.listingTags" :class="['lofty-status-tag', tag.style.className]">{{ tag.value }}</div>
          <div class="house-base-info">
            <p class="house-address">{{house.address}}</p>
            <p class="house-basic">
              <span v-for="item in house.basic" :key="item.key">{{item.text}}</span>
            </p>
          </div>
          <div class="house-price">{{house.price}}</div>
        </div>

        <div class="note-write">
          <div class="note-title">
            <div>Note</div>
            <span class="note-share">Share with my Agent</span>
            <Switch v-model="house.leadListingSyncCrm" @change="changeSync"></Switch>
          </div>
          <p v-show="!isEdit" class="note-text">
            {{ house.leadListingNote}}
          </p>
          <textarea v-show="isEdit" v-model="text" placeholder="Type Something" maxlength="3000"></textarea>
        </div>

        <div class="note-footer">
          <template v-if="!isEdit">
            <div class="note-date">{{ dateFormat('MM/dd/yyyy', house.leadListingNoteTime)}}</div>
            <span class="lofty_iconfont lofty-icon-edit_01" @click="handleEdit"></span>
            <span class="lofty_iconfont lofty-icon-delete" @click="handleDelete"></span>
          </template>
          <div v-show="isEdit" class="lofty-btn" @click="saveNote">Save</div>
        </div>
      </div>
    </div>
  </pop>
</template>

<script setup>
import http from '@/api'
import { resizeImg, THUMB_IMG_WIDTH } from '@/common/format/img-format.js';
import EmptyImage from "@/static/feature-listing-slider.jpg";
import Switch from "@/components/switch/index.vue";
import pop from '@/components/pop/index.vue';
import util from "@/util/index.js";
import dateFormat from '@/common/format/date-format.js';
const noImg = LoftyIdxUtils.static_url(EmptyImage)
const { house, isView, onClose }  = defineProps({house: Object, isView: Boolean, onClose: Function})
const popRef = useTemplateRef('popRef')
const isEdit = ref(!isView)
const text = ref('')

function handleEdit() {
  text.value = house.leadListingNote
  isEdit.value = true
}

const isSaving = ref(false)
async function handleDelete() {
  if(isSaving.value) {
    return
  }
  isSaving.value = true
  const data = { listingId: house.id }
  const res = await http.post('/lead/operate/rating/delete-note', { data })
  if(res.status.code === 0) {
    close()
    util.toast('Delete Successfully', 3000)
    house.leadListingNote = ''
    isSaving.value = false
  }
}

async function saveNote() {
  if(isSaving.value) {
    return
  }
  if(!text.value) {
    util.toast('Please Type Something', 2000)
    return
  }
  const data = {
    listingId: house.id,
    note: text.value
  }
  isSaving.value = true
  const res = await http.post('/lead/operate/rating/update', { data })
  if(res.status.code === 0) {
    close()
    util.toast('Save Successfully', 3000)
    house.leadListingNote = text.value
    isSaving.value = false
  }
}
async function changeSync(val) {
  const data = {
    listingId: house.id,
    syncCrm: val
  }
  await http.post('/lead/operate/rating/syncCrm', { data })
}
function close() {
  popRef.value?.close();
}

onMounted(()=>{
  popRef.value?.open();
})
</script>
<style lang="scss">
.note-pop-container {
  width: 700px;
  background: #fff;
  @include media-600 {
    width: 350px;
    margin: 0 auto;
  }
  .note-title {
    font-size: 16px;
    height: 50px;
    font-family: var(--lofty-font-bold);
    color: rgba(25, 25, 25, 1);
    border-bottom: rgba(218, 218, 218, 0.5) solid 1px;
    padding-left: 20px;
    padding-top: 16px;
    position: relative;
    .lofty-icon-close {
      position: absolute;
      right: 20px;
      top: 15px;
      cursor: pointer;
    }
  }
}
.note-pop-content {
  padding: 20px 30px 30px 30px;
  @include media-600 {
    padding: 20px;
  }
  .house-info {
    height: 120px;
    background: rgba(237, 239, 246, 1);
    display: flex;
    position: relative;
    @include media-600 {
      flex-wrap: wrap;
      height: fit-content;
      background: #fff;
    }
    >img {
      width: 190px;
      @include media-600 {
        width: 100%;
        height: 120px;
      }
    }
    .lofty-status-tag {
      position: absolute;
      left: 10px;
      top: 10px;
      height: 22px;
      padding: 0 6px;
      border-radius: 2px;
      color: #fff;
      font-size: 12px;
      font-weight: 400;
      line-height: 22px;
      text-align: center;
      margin: 0;
    }
    .house-base-info {
      padding: 15px;
      width: 310px;
      @include media-600 {
        width: 210px;
        padding: 10px 0 0 0;
      }
      .house-address {
        font-size: 16px;
        line-height: 24px;
        font-family: var(--lofty-font-regular);
        display: -webkit-box;
        white-space: normal;
        overflow: hidden;
        text-overflow: ellipsis;
        /*! autoprefixer: ignore next */
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        word-break: break-word;
        @include media-600 {
          font-size: 14px;
        }
      }
      .house-basic {
        font-size: 14px;
        color: rgba(80, 80, 80, 1);
        margin-top: 20px;
        font-family: var(--lofty-font-regular);
        @include media-600 {
          margin-top: 10px;
          font-size: 12px;
        }
        span + span {
          padding-left: 7px;
          &::before {
            content: "|";
            margin-right: 10px;
          }
        }
      }
    }
    .house-price {
      position: absolute;
      top: 20px;
      right: 20px;
      color: rgba(17, 17, 17, 1);
      font-size: 20px;
      font-family: var(--lofty-font-bold);
      @include media-600 {
        top: 130px;
        right: 0;
      }
    }
  }
}
.note-write {
  margin-top: 30px;
  .note-title {
    display: flex;
    color: rgba(25, 25, 25, 1);
    font-size: 18px;
    font-family: var(--lofty-font-bold);
    .note-share {
      font-family: var(--lofty-font-regular);
      margin-left: auto;
      color: rgba(80, 80, 80, 1);
      font-size: 14px;
    }
  }
  .note-text {
    margin-top: 10px;
    font-size: 14px;
    line-height: 21px;
    color: rgba(85, 85, 85, 1);
    font-family: var(--lofty-font-regular);
  }
  textarea {
    width: 100%;
    min-height: 120px;
    padding: 10px;
    margin-top: 10px;
    font-size: 14px;
    border: rgba(218, 218, 218, 1) solid 1px;
    border-radius: 0;
    font-family: var(--lofty-font-regular);
    outline: none;
    transition: border-color 0.3s ease;
    resize: none;
    &:focus {
      border-color: #111
    }
  }
}
.note-footer {
  display: flex;
  align-items: center;
  margin-top: 15px;
  .note-date {
    font-size: 12px;
    color: rgba(168, 168, 168, 1);
    font-family: var(--lofty-font-regular);
  }
  .lofty_iconfont {
    font-size: 16px;
    cursor: pointer;
    width: 24px;
    height: 24px;
    border-radius: 2px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #505050;
    &:hover {
      background: rgba(218, 218, 218, 0.3);
    }
  }
  .lofty-icon-edit_01 {
    margin-left: auto;
    margin-right: 4px;
  }
  .lofty-icon-delete:hover {
    color: rgba(240, 69, 76, 1);
  }
  .lofty-btn {
    width: 80px;
    margin-left: auto;
  }
}
</style>