import '@/styles/global.scss';
import { createModule } from '@/module';
import { initStore } from './store.js';
import { createApp } from 'vue';
import SearchBar from './searchBar.vue';
import ListingFilter from './listingFilter.vue';
import ListingPagination from './listingPagination.vue';
import ListingMap from './listingMap.vue';
import { userState } from '@/common/sign-log/user.js';
import { listingTrigger } from '@/common/popup-trigger.js';
import { autoLogin } from '@/common/auto-login.js';
import { autoVow } from '@/common/verify-vow.js';
import showMlsPop from '@/common/popup-mls.js';
import { checkMlsCompliance } from '@/common/mls-compliance.js';

(async () => {
    userState.loginReady = autoLogin().catch(() => {});
    autoVow();

    await userState.initState(() => {
        listingTrigger();
        userState.mlsList?.forEach?.((mls) => showMlsPop(mls));
    });

    checkMlsCompliance();

    jQuery('.lofty-listing-page').ready(function () {
        // when using shortcode, one page may contain multiple modules
        const modules = document.querySelectorAll('.lofty-listing-page');
        if (modules.length > 0) {
            modules.forEach((m) => {
                const moduleId = m.getAttribute('id');
                const module = createModule(moduleId);
                const { id, $ } = module;
                initStore(module);
                const config = module.getModuleData();

                createApp(SearchBar, { id }).mount($('#lofty-listing-search'));
                createApp(ListingFilter, { id }).mount(
                    $('#lofty_filter_container')
                );
                createApp(ListingPagination, { id }).mount(
                    $('#lofty_pagination_container')
                );

                if (config.hasMap) {
                    createApp(ListingMap, { id }).mount(
                        $('#lofty-map-container')
                    );
                }
            });
        }
    });
})();
