import { getQueryParams } from '@/util';
import http from '@/api';

export const checkMlsCompliance = async function () {
    const params = getQueryParams();
    const { mlsOrgId, complianceCheck } = params;

    // only proceed if both required parameters are present
    if (!mlsOrgId || !complianceCheck) return;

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
