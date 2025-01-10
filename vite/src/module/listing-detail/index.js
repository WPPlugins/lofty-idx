import { getStorage, isMobile } from '@/util';
import { createModule } from '@/module';
import { initStore } from './store.js'
import { createApp } from 'vue'
import SwiperPictures from './swiperPictures.vue'
import ShowMoreButton from './showMoreButton.vue'
import SaveFavorite from './saveFavorite.vue';
import checkLogin from "@/common/sign-log/index.js";
import { userState } from '@/common/sign-log/user.js'

jQuery(".lofty-listing-detail-page").ready(function () {
  userState.checkLogin();
  const moduleId =
    document.querySelector(".lofty-listing-detail-page")?.getAttribute("id") || "";
  const module = createModule(moduleId);
  const { id, $ } = module;
  initStore(module);
  createApp(SwiperPictures, { id }).mount($("#lofty-listing-pictures"));
  createApp(ShowMoreButton, { id }).mount($("#lofty-open-fields"));
  createApp(SaveFavorite, { id }).mount($(".lofty-btn-item.lofty-save"));
  setTimeout(()=>{
    isMobile && hideEmptyKeyDetail();
    if (getStorage("no_popup")) return;
    checkLogin()
  }, 3000)

  function hideEmptyKeyDetail(){
    const paragraphs = document.querySelectorAll('.lofty-detail-key-detail-item');
    paragraphs.forEach(paragraph => {
      const childElements = paragraph.querySelectorAll('*');
      let hasText = false;
      childElements.forEach(child => {
        if (child.textContent.trim()) {
          hasText = true;
        }
      });
      if (!hasText) {
        paragraph.style.display = 'none';
      }
    })
  }
});
