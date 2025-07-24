import '@/styles/global.scss';
import './style.scss';
import { createApp } from 'vue'
import { createModule } from '@/module';
import { initStore } from './store.js';
import { userState } from "@/common/sign-log/user.js";
import showMlsPop from "@/common/popup-mls.js";
import { autoVow } from "@/common/verify-vow.js";
import MarketReport from "./index.vue";

autoVow();
userState.initState(()=>{
    userState.mlsList?.forEach?.(mls => showMlsPop(mls))
});

jQuery('.lofty-market-report-page').ready(function () {
    const modules = document.querySelectorAll('.lofty-market-report-page');
    modules.forEach( m => {
        const moduleId = m.getAttribute('id')
        const module = createModule(moduleId)
        initStore(module);
        const { id, $ } = module
        createApp(MarketReport, { id }).mount($('#lofty-market-report-container'))
    })
})