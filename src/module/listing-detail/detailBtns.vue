<template>
  <div class="lofty-btn-item lofty-save" @click="toggleHeartStatus" v-if="!sold">
    <i class="lofty_iconfont" :class="collectStatus ? 'lofty-icon-heart-fill' : 'lofty-icon-heart'"></i>
    <span>Save</span>
  </div>

  <Dropdown :menu-style="{padding: '0', width: '300px'}" :right="0" trigger="click" hide-arrow mobile-fix :fit-width="false">
    <div class="lofty-btn-item lofty-share">
      <i class="lofty_iconfont lofty-icon-big-normal-share"></i>
      <span>Share</span>
    </div>
    <template #menu>
      <ul class="lofty-links">
        <li v-for="item in menuItems" @click.prevent="(()=> item.fn?.())">
          <component :is="item.icon" />
          <span>{{ item.name }}</span>
        </li>
      </ul>
    </template>
  </Dropdown>
</template>

<script setup>
import store from './store.js'
import collectHouse from '@/common/collect-house.js';
import Dropdown from "@/components/dropdown/index.vue";
import {
  IconCopy,
  IconTwitter,
  IconFacebook,
  IconPinterest,
  IconMail,
  IconPrinter
} from '@/admin/icons'
import {useCopy} from '@/hooks/useCopy.js'

const props = defineProps({ id: String })
const {
  collectStatus,
  listingId,
  info,
  sold,
} = store[props.id]
const { copyCode } = useCopy()

async function toggleHeartStatus() {
  collectHouse(listingId, collectStatus.value, () => {
    collectStatus.value = !collectStatus.value
  })
}

// share btn
const platformShares={
  twitter: 'https://twitter.com/share?text=Instantly view all photos and details of this hot listing and own the perfect place before other buyers. &url=',
  facebook: 'https://www.facebook.com/sharer/sharer.php?u=',
  pinterest: 'https://pinterest.com/pin/create/button/?url='
}
const menuItems = [
  { icon: IconTwitter, name: 'X', fn: ()=> sharePage(platformShares.twitter)},
  { icon: IconFacebook, name: 'Facebook', fn: ()=> sharePage(platformShares.facebook)},
  { icon: IconPinterest, name: 'Pinterest', fn: ()=> sharePage(platformShares.pinterest) },
  { icon: IconMail, name: 'Email', fn: openEmail },
  { icon: IconCopy, name: 'Copy Link', fn: copyLink},
  { icon: IconPrinter, name: 'Print', fn: ()=> {
    setTimeout(window.print, 100)
  } },
]

function sharePage(platformShareUrl=''){
  openCenteredWindow(`${platformShareUrl}${window.location.href}`)
}

function openCenteredWindow(url) {
    const width = 800;
    const height = 600;
    const left = (window.screen.availWidth - width) / 2;
    const top = (window.screen.availHeight - height) / 2;
    const features = [
        `width=${width}`,
        `height=${height}`,
        `left=${left}`,
        `top=${top}`,
        'resizable=yes',
        'scrollbars=yes',
        'noopener'
    ].join(',');
    window.open(url, 'CenteredWindow', features);
}

function openEmail(){
  const link = document.createElement('a');
  const subject = encodeURIComponent('Hot Listing - ' + info?.value?.address || '');
  const body = encodeURIComponent('Hi. Take a look at this property: ' + window.location.href);
  // you should setup local default mail client, otherwise can't open mailto link
  link.href = `mailto:?subject=${subject}&body=${body}`;
  link.target = '_blank'
  link.rel = 'noopener'
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
}

function copyLink(){
  copyCode(window.location.href)
}
</script>

<style lang="scss">
 .lofty-btn-item:hover::after {
     content: '';
     width: 100%;
     height: 100%;
     position: absolute;
     left: 0;
     top: 0;
     background-color: rgba(17, 17, 17, 0.05);
 }
 .lofty-links {
    background-color: #fff;
    padding: 10px;
    > li {
      display: flex;
      align-items: center;
      justify-content: flex-start;
      column-gap: 15px;
      width: 100%;
      height: 44px;
      padding: 12px 10px;
      cursor: pointer;
      &:hover{
        background-color: rgba(17, 17, 17, 0.05);
      }
    }
  }
</style>
