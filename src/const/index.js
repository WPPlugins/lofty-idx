export const LOFTY_CURRENCY_SYMBOL = _LOFTY_CURRENCY_SYMBOL_ || '$';


/**
 * 请求头 Lofty-Version 的值，形如 "1.9.8_US"，用来在网络面板里看站点装的插件版本。
 *
 * 版本号由 PHP 通过 wp_localize_script 下发（LoftyIdxUtils.version，
 * LoftyIDXTemplateServiceProvider::add_custom_scripts），不在构建时写入，
 * 原因见 vite.config.js。在发请求时读取，不在模块加载时读取。
 */
export const getLoftyVersion = function () {
    const version = typeof window !== 'undefined' ? window.LoftyIdxUtils?.version : '';
    return version ? `${version}_${_LOFTY_REGION_}` : 'no_version';
};

export const LOFTY_IS_DEV = _LOFTY_IS_DEV_ || false;

console.log('LOFTY_IS_DEV', LOFTY_IS_DEV);

/**
 * Lead type values the backend expects in the register `roles` field.
 *
 * Same values as site-cms (site/src/common/const.js `leadTypes`) and the backend enum
 * LeadBo.LeadListingTypeEnum. A value the backend does not recognise is stored as Other.
 */
export const leadTypes = {
    Buyer: '2',
    Seller: '1',
    Renter: '5',
    Investor: '6',
    Agent: '7',
    Homeowner: '8',
    Landlord: '9',
    Other: '-1',
};
