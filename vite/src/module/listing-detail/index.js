import '@/styles/global.scss';
import { getStorage, isMobile } from '@/util';
import { createModule } from '@/module';
import { initStore } from './store.js'
import { createApp } from 'vue'
import SwiperPictures from './swiperPictures.vue'
import ShowMoreButton from './showMoreButton.vue'
import RequestTour from './requestTour.vue';
import DetailBtns from './detailBtns.vue';
import DetailMap from './detailMap.vue';
import SimilarListing from './similarListing.vue';
import checkLogin from "@/common/sign-log/index.js";

jQuery(".lofty-listing-detail-page").ready(function () {
  const moduleId =
    document.querySelector(".lofty-listing-detail-page")?.getAttribute("id") || "";
  const module = createModule(moduleId);
  const { id, $ } = module;
  initStore(module);
  const { mapCenter } = module.getModuleData()
  createApp(SwiperPictures, { id }).mount($("#lofty-listing-pictures"));
  createApp(ShowMoreButton, { id }).mount($("#lofty-open-fields"));
  createApp(DetailBtns, {id}).mount($('.lofty-detail-btns'))
  createApp(RequestTour, { id }).mount($("#lofty-request-tour"));
  if(mapCenter.lat && mapCenter.lng) {
    createApp(DetailMap, { id }).mount($("#lofty-detail-map-container"));
  }
  createApp(SimilarListing, { id }).mount($("#lofty-detail-similar-listings"));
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
