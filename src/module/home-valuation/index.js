import '@/styles/global.scss';
import { createApp } from 'vue'
import { createModule } from '@/module';
import { initStore } from './store.js';
import { userState } from "@/common/sign-log/user.js";
import HomeValuation from './index.vue'

jQuery('.lofty-home-valuation-page').ready(function () {
    const modules = document.querySelectorAll('.lofty-home-valuation-page');
    userState.initState(()=>{
        modules.forEach( m => {
            const moduleId = m.getAttribute('id')
            const module = createModule(moduleId)
            initStore(module);
            const { $, getModuleData } = module
            const { config, imgUrl, submitJs } = getModuleData()
            createApp(HomeValuation, { config, imgUrl, submitJs }).mount($('#lofty-home-valuation-container'))
        })
    });
})