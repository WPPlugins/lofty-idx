import http from '@/api';
import formatHouse from '@/common/format/house-format.js';
import { isMobile } from '@/util/index.js';
import {
    SPECIFIC_MLS_ID,
    getOfficeStatus,
    getTemplate,
} from '@/common/mls-compliance.js';

const store = {};
function createStore(module) {
    const data = module.getModuleData();
    const state = {
        module,
        data,
        layout: data.layout || 'grid',
        featuredListingName: data.featuredListingName,
        list: ref([]),
        showMore: ref(data.layoutConfig.showButton),
        moreText: ref(data.layoutConfig.buttonText),
        isShortCode: !!data.shortcode_config.layout,
        shortcode_config: data.shortcode_config,
    };
    const methods = {
        async searchList() {
            const options = {
                action: 'lofty_idx_api',
                data: {
                    pageSize: data.layoutConfig.default,
                    page: 1,
                    listingType: 'featured-listing',
                    featureListingName:
                        data.featureListingName || 'WP_CUSTOM_FEATURED_LISTING',
                },
                headers: {},
            };
            if (!state.isShortCode) {
                options.headers.trackingpagekey = 'featured_listing';
            }
            const res = await http.get('/search/realTimeListings', options);

            const listings = res.data.listings;
            const listingIds = [];
            for (const house of listings) {
                if (SPECIFIC_MLS_ID.includes(house.mlsOrgId))
                    listingIds.push(house.id);
            }
            if (listingIds?.length) {
                const resOfficeStatus = await getOfficeStatus(
                    listingIds,
                    false
                );

                if (resOfficeStatus && Object.keys(resOfficeStatus).length) {
                    listings.forEach((house, index) => {
                        const officeStatus = resOfficeStatus[house.id] || false;
                        listings[index] = {
                            ...house,
                            mlsOrg: {
                                ...house.mlsOrg,
                                cardTemplate: getTemplate(
                                    house,
                                    officeStatus,
                                    'cardTemplate'
                                ),
                            },
                        };
                    });
                }
            }
            listings.forEach((item) => formatHouse(item));
            state.list.value = listings;
        },
        moreClick() {
            const a = document.createElement('a');
            a.target = isMobile ? '_self' : '_blank';
            a.rel = 'noopener';
            a.href = `/listing/?featureListingName=${data.featureListingName}&pageKey=search`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        },
    };
    return {
        ...state,
        ...methods,
        onload: methods.searchList(),
    };
}
export function initStore(module) {
    store[module.id] = createStore(module);
}

export default store;
