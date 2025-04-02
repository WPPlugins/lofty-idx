import { createApp } from 'vue'
import { createModule } from '@/module';
import { initStore } from './store.js';
import ThreeData from "./threeData.vue";
import NewListing from "./newListing.vue";
import PendingListing from "./pendingListing.vue";
import SoldListing from "./soldListing.vue";
import { userState } from "@/common/sign-log/user.js";
import showMlsPop from "@/common/popup-mls.js";
import { autoVow } from "@/common/verify-vow.js";

autoVow();
userState.initState(()=>{
    userState.mlsList.forEach(mls => showMlsPop(mls))
});

jQuery('.lofty-market-report-page').ready(function () {
    const modules = document.querySelectorAll('.lofty-market-report-page');
    modules.forEach( m => {
        const moduleId = m.getAttribute('id')
        const module = createModule(moduleId)
        initStore(module);
        const { id, $, getModuleData } = module
        const config = getModuleData()
        createApp(ThreeData, { id }).mount($('#market-report-three-data'))
        if(config.show_new) {
            createApp(NewListing, { id }).mount($('#market-report-new-listings'))
        }
        if(config.show_pending) {
            createApp(PendingListing, { id }).mount($('#market-report-pending-listings'))
        }
        if(config.show_sold) {
            createApp(SoldListing, { id }).mount($('#market-report-sold-listings'))
        }
    })
})