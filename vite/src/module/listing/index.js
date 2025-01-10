import '@/styles/global.scss'
import { getStorage } from '@/util';
import { createModule } from '@/module';
import { initStore } from './store.js'
import { createApp } from 'vue'
import SearchBar from "./searchBar.vue";
import ListingFilter from "./listingFilter.vue";
import ListingPage from './listingPage.vue';
import ListingMap from './listingMap.vue';
import checkLogin from "@/common/sign-log/index.js";
import { userState } from '@/common/sign-log/user.js'

jQuery('.lofty-listing-page').ready(function() {
  // when use shortcode, one page may contain multiple modules
  const modules = document.querySelectorAll('.lofty-listing-page')

  if(modules.length > 0){
    modules.forEach(m => {
      const moduleId = m.getAttribute('id')
      const module = createModule(moduleId)
      const { id, $ } = module
      initStore(module)
      const config = module.getModuleData()
      createApp(SearchBar, { id }).mount($('#lofty-listing-search'))
      createApp(ListingFilter, { id }).mount($('#lofty_filter_container'))
      createApp(ListingPage, { id }).mount($('#lofty_pagination_container'))
      if (config.hasMap) {
        createApp(ListingMap, { id }).mount($('#lofty-map-container'))
      }
    })
    userState.checkLogin();
    setTimeout(()=>{
      if (getStorage("no_popup")) return;
      checkLogin()
    }, 5000)
  }
});
