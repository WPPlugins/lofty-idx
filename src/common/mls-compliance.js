import { getQueryParams } from '@/util';
import { getProviderText } from './format/house-format';
import http from '@/api';
import { userState } from './sign-log/user';

export const checkMlsCompliance = async function () {
    const params = getQueryParams();
    const { mlsOrgId, complianceCheck } = params;

    /**
     * 22000 is the manual listing id - fixed value, it's a our internal data
     * we'll skip it
     */
    if (!mlsOrgId || !complianceCheck || mlsOrgId === 22000) return;
    getMlsStatus(mlsOrgId);
};

export const getMlsStatus = async (mlsOrgId) => {
    if (!mlsOrgId || mlsOrgId === 22000) return;
    try {
        const response = await http.get(`/listing/site-mls/${mlsOrgId}`);

        // if the site is pending or data is null, add the pending class
        if (
            !response.data ||
            !response.data.applyStatus ||
            response.data.applyStatus !== 1
        ) {
            document.body.classList.add('lofty-site-pending');
        }
    } catch (error) {
        console.error('error', error);
    }
};

const MLS_ORGS = {
    BahamasMLS: {
        id: 878,
        name: 'BahamasMLS',
        defaultText: 'Courtesy of: The Bahamas MLS',
    },
    NWMLS: {
        id: 585,
        name: 'Northwest MLS (NWMLS)',
    },
};

// Render an extra copy of the listing broker attribution next to every CTA button
// MLS Grid IDX Rule 22: attribution must be adjacent to any contact broker button,
// same prominence as the button. Mirrors site-cms common/mls.js isAttributionNextToCta.
// https://loftyinc.atlassian.net/browse/WT-757
const MLS_ATTRIBUTION_NEXT_TO_CTA_IDS = [MLS_ORGS.NWMLS.id];

export const isAttributionNextToCta = (house) => {
    const mlsId = Number(house?.mlsOrg?.id);
    if (!mlsId || isNaN(mlsId)) return false;
    return MLS_ATTRIBUTION_NEXT_TO_CTA_IDS.includes(mlsId);
};

export const SPECIFIC_MLS_ID = [MLS_ORGS.BahamasMLS.id];

const isSpecificMLS = (house, mlsKey) => {
    if (!house?.mlsOrg?.id) return false;
    return house.mlsOrg.id === MLS_ORGS[mlsKey].id;
};

export const getTemplate = (house, officeStatus, templateKey = 'template') => {
    if (!house || !house.mlsOrg || !house.mlsOrg[templateKey]) return '';
    if (isSpecificMLS(house, 'BahamasMLS')) {
        return officeStatus
            ? getProviderText(house.mlsOrg[templateKey], house)
            : MLS_ORGS.BahamasMLS.defaultText;
    }
    return house.mlsOrg[templateKey];
};

/**
 * @param {*} listingManagementType - 10 is office type's value - hard code
 * @returns
 */

export const getOfficeStatus = async (
    listingIds,
    listingType,
    listingManagementType = 10
) => {
    if (!listingIds || !listingIds.length) {
        console.warn('listing id is empty in getOfficeStatus');
        return {};
    }

    try {
        const response = await http.post('/listing/mls/checkInOffice', {
            data: {
                listingIds,
                soldFlag: listingType,
                listingManagementType,
                userId: userState.agent.id,
            },
        });

        if (response.data && typeof response.data === 'object') {
            return response.data;
        }
        return {};
    } catch (error) {
        console.error('error call api in getOfficeStatus:', error);
        return {};
    }
};

/**
 * 1: above - show above the price
 * 2: under - show below the copy right part
 * 3: top - show right below the image
 */

export async function getHouseOfficeStatus(data, isSold) {
    if (!data?.listings) {
        return data;
    }

    let list = data.listings || data.house || [];
    let listingIds = [];
    list.forEach((v) => {
        if (SPECIFIC_MLS_ID.includes(v.mlsOrg?.id)) {
            listingIds.push(v.id);
        }
    });
    if (!listingIds.length) {
        return data;
    }

    const res = await getOfficeStatus(listingIds, isSold);
    if (!res) {
        return data;
    }

    data.listings.forEach((v) => {
        if (listingIds.includes(v.id)) {
            v.mlsOrg.cardTemplate = getTemplate(v, res[v.id], 'cardTemplate');
            v.mlsOrg.template = getTemplate(v, res[v.id], 'template');
        }
    });
    return data;
}
