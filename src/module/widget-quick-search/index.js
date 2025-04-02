import '@/styles/global.scss';
import { createModule } from '@/module';
import { initStore } from './store.js';
import { createApp } from 'vue';
import QuickSearchBar from './quickSearchBar.vue';
jQuery('.lofty-widget-quick-search-container').ready(function () {
    const modules = document.querySelectorAll('.lofty-widget-quick-search-container');
    modules.forEach(m => {
        const moduleId = m.getAttribute('id')
        const module = createModule(moduleId)
        const { id, $ } = module
        initStore(module);
        createApp(QuickSearchBar, {id}).mount($('#lofty-widget-quick-search-app'))
    })
})