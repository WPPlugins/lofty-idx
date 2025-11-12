import '@/styles/global.scss';
import './style.scss';
import { createApp } from 'vue';
import { createModule } from '@/module';
import { initStore } from './store.js';
import ListingSlider from './listingSlider.vue';
import ListingGrid from './listingGrid.vue';
import ListingGallery from './listingGallery.vue';
import { userState } from '@/common/sign-log/user.js';
import { featureListingTrigger } from '@/common/popup-trigger.js';
import showMlsPop from '@/common/popup-mls.js';
import { autoVow } from '@/common/verify-vow.js';

(async () => {
    autoVow();
    userState.initState(() => {
        featureListingTrigger();
        userState.mlsList?.forEach?.((mls) => showMlsPop(mls));
    });
    jQuery('.lofty-feature-listing-page').ready(function () {
        const modules = document.querySelectorAll(
            '.lofty-feature-listing-page'
        );
        modules.forEach((m) => {
            const moduleId = m.getAttribute('id');
            const module = createModule(moduleId);
            initStore(module);
            const { id, $, getModuleData } = module;
            const layout = getModuleData().layout || 'grid';
            const config = getModuleData().layoutConfig;
            if (layout === 'gallery') {
                createApp(ListingGallery, { id, config }).mount(
                    $('#lofty-feature-listing-container')
                );
            } else if (layout === 'slider') {
                createApp(ListingSlider, { id, config }).mount(
                    $('#lofty-feature-listing-container')
                );
            } else {
                createApp(ListingGrid, { id, config }).mount(
                    $('#lofty-feature-listing-container')
                );
            }
        });
    });
})();
