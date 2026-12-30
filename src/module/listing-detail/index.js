import '@/styles/global.scss';
import { createModule } from '@/module';
import { initStore } from './store.js'
import { createApp } from 'vue'
import SwiperPictures from './swiperPictures.vue'
import ShowMoreButton from './showMoreButton.vue'
import RequestTour from './requestTour.vue';
import DetailBtns from './detailBtns.vue';
import DetailMap from './detailMap.vue';
import SimilarListing from './similarListing.vue';
import { userState } from '@/common/sign-log/user.js';
import { listDetailTrigger } from "@/common/popup-trigger.js";
import { autoLogin } from '@/common/auto-login.js';
import { autoVow } from "@/common/verify-vow.js";

userState.loginReady = autoLogin().catch(() => {});
autoVow();
userState.initState(()=>{
  listDetailTrigger();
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
  });
});
