import util from '@/util/index.js';
import numberFormat from './number-format.js';
import { userState } from '@/common/sign-log/user.js';

export const getSqftText = function (house) {
    let [area, unit, decimal] = [house.sqft || 0, 'SqFt', 0];
    const { totalAvailableAcres } = house;
    if (house.propertyType === 'Vacant Land') {
        area = totalAvailableAcres / (10890 * 4);
        unit = 'Acres';
        decimal = 2;
    } else if (area === 0) {
        if (totalAvailableAcres >= 10890) {
            area = totalAvailableAcres / (10890 * 4);
            unit = 'Acres Lot';
            decimal = 2;
        } else {
            area = totalAvailableAcres;
            unit = 'Sqft Lot';
        }
    }
    if (area > 0) {
        return `${
            house.isProtected ? '***' : numberFormat(area.toFixed(decimal))
        } ${unit}`;
    }
};

export const getBasic = function (data) {
    const { isProtected } = data;
    if (data.commercialRealEstate) {
        const sqftUnit = data.sqft + 'SqFt';
        let sqft = '';
        if (sqftUnit) {
            sqft = (data.sqft > -1 ? data.sqft : '-') + sqftUnit;
        }
        return [sqft, data.lotSizeWithUnit, data.pricePerSqft];
    } else {
        let [bedText, bathText, sqftText] = ['', '', getSqftText(data)];
        if (data.bedrooms > 0) {
            bedText =
                data.bedrooms === 1
                    ? '1 Bed'
                    : `${numberFormat(data.bedrooms)} Beds`;
        }
        if (data.bathrooms > 0) {
            bathText =
                data.bathrooms === 1
                    ? '1 Bath'
                    : `${numberFormat(data.bathrooms)} Baths`;
        }
        let arr = [];
        if (bedText) {
            arr.push({ key: 'bed', text: isProtected ? '*** Bed' : bedText });
        }
        if (bathText) {
            arr.push({
                key: 'bath',
                text: isProtected ? '*** Bath' : bathText,
            });
        }
        if (sqftText) {
            arr.push({ key: 'sqft', text: sqftText });
        }
        return arr;
    }
};
const escapeMap = {
    '&nbsp;': ' ',
    '&lt;': '<',
    '&gt;': '>',
    '&quot;': '"',
    '&amp;': '&',
    '&#10;': '\n',
    '&#9;': '\t',
    '&#39;': "'",
};
export function getProviderText(template, info) {
    let templateStr = (template || '').replace(
        RegExp(/&(?:lt|gt|quot|amp|#39|#10|#9|nbsp);/, 'g'),
        function (matcher) {
            return escapeMap[matcher];
        }
    );
    if (!templateStr) {
        return '';
    }
    let templateSentences = template.split('<br>');
    return templateSentences
        .map((templateSentence) =>
            calcStringFromTemplate(templateSentence, info)
        )
        .filter((v) => v)
        .join('\n');
}
// Every caller puts the result into HTML (v-html / innerHTML). The template is Lofty-maintained
// compliance markup, but the field values come from MLS feeds, so they are escaped here.
// Existing entities such as &amp; are kept as they are.
function escapeTemplateValue(value) {
    return String(value)
        .replace(/&(?!(?:[a-zA-Z][a-zA-Z0-9]*|#\d+|#x[0-9a-fA-F]+);)/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}
function calcStringFromTemplate(templateSentence, info) {
    if (
        !templateSentence || //empty
        !/#([^{]*){(.*?)}([^#]*)#/.test(templateSentence) // has no variable
    ) {
        return templateSentence;
    }
    let hasInfoValue = false;
    let preHasValue = true;
    let ret = templateSentence.replace(
        /([^#]*)#([^{]*){(.*?)}([^#]*)#/gm,
        function (_, preDelimiter, leftStr, variableName, rightStr, startIdx) {
            let infoText = info[variableName];
            const curHasValue = !!infoText;
            const fullText = curHasValue
                ? leftStr + escapeTemplateValue(infoText) + rightStr
                : '';
            try {
                if (startIdx == 0) {
                    return preDelimiter + fullText;
                }
                if (!curHasValue) {
                    return '';
                }
                if (!preHasValue) {
                    // If the previous variable has no value ， then the middle connector do not
                    preDelimiter = '';
                }
                if (!preDelimiter && !leftStr) {
                    // There is no gap between the previous value
                    return (hasInfoValue ? ' • ' : '') + fullText;
                }
                return preDelimiter + fullText;
            } finally {
                preHasValue = curHasValue;
                hasInfoValue = hasInfoValue || curHasValue;
            }
        }
    );
    // all variable not exist, then not show the sentense
    return hasInfoValue ? ret : '';
}

export function getHouseProtected(house) {
    const { soldProtected = '' } = house.mlsOrg;
    if (!userState.loginStatus.value || !userState.vowStatus.value) {
        return soldProtected.includes(house.listingStatus);
    }
    return false;
}
/**
 * 按站点固定链接设置规范房源链接的尾斜杠。
 *
 * 后端下发的 detailUrl / detailLink 一律不带尾斜杠，而 WordPress 的
 * redirect_canonical() 会把非规范形式 301 到规范形式 —— 尾斜杠站点上每次房源点击
 * 都先吃一个 301（Blok 实测约 227,000 次/天）。
 *
 * use_trailing_slashes 由 PHP 通过 wp_localize_script 下发
 * （LoftyIDXTemplateServiceProvider::add_custom_scripts）。取不到时不做任何处理：
 * 猜错方向会制造反向的 301，比不改更糟。
 *
 * 与 PHP 侧 LoftyIDXHelpers::normalize_permalink() 同一口径，改动要两边一起改。
 */
export const normalizePermalink = function (url) {
    if (typeof url !== 'string' || url === '') {
        return url;
    }
    // The link is bound to href: only http(s) and relative links (VRP-1750). Same rule as
    // LoftyIDXHelpers::normalize_permalink on the PHP side.
    // eslint-disable-next-line no-control-regex
    const compact = url.replace(/[\u0000-\u0020\u007f]+/g, '');
    if (/^[a-z][a-z0-9+.\-]*:/i.test(compact) && !/^https?:/i.test(compact)) {
        return '';
    }
    // wp_localize_script() 会把顶层标量转成字符串：true → "1"，false → ""，
    // 只有 null（plain 固定链接）保持 null。只认 boolean 的话这里永远走不到（AM-633411）。
    const flag = window.LoftyIdxUtils?.use_trailing_slashes;
    let useTrailingSlashes;
    if (flag === true || flag === '1') {
        useTrailingSlashes = true;
    } else if (flag === false || flag === '') {
        useTrailingSlashes = false;
    } else {
        return url;
    }

    const [, path = '', suffix = ''] = url.match(/^([^?#]*)([?#].*)?$/) || [];
    if (!path || path === '/') {
        return url;
    }
    // 指向具体文件的地址（最后一段是 .jpg / .css 这类扩展名）不参与尾斜杠规范化。
    // 只认字母扩展名：房源地址 slug 里的 "1.5-acre"、"st.-louis" 不能被误判成文件。
    if (/\.[a-zA-Z]{2,4}$/.test(path)) {
        return url;
    }

    const normalized = useTrailingSlashes
        ? (path.endsWith('/') ? path : path + '/')
        : path.replace(/\/+$/, '');
    return normalized + suffix;
};

export default function (house) {
    // 链接归一化放在这个统一入口：列表、地图 marker、相似房源、profile 收藏
    // 走的都是它（PHP 侧对应 LoftyIDXHouseHelper::format_house_card）。
    if (house.detailUrl) {
        house.detailUrl = normalizePermalink(house.detailUrl);
    }
    if (house.detailLink) {
        house.detailLink = normalizePermalink(house.detailLink);
    }
    house.mlsLogo = util.isMobile
        ? house.mlsOrg?.smallLogo || house.mlsOrg?.logo
        : house.mlsOrg?.logo;
    if (house.soldDate) {
        house.priceChange = house.price !== house.soldPrice;
        if (house.soldPrice > house.price) {
            house.priceTrend = 'up';
        } else if (house.soldPrice < house.price) {
            house.priceTrend = 'down';
        }
        house.priceChangePercent =
            (
                (100 * Math.abs(house.soldPrice - house.price)) /
                house.price
            ).toFixed(1) + '%';
    }
    house.isProtected = getHouseProtected(house);
    house.basic = getBasic(house);
    house.showMls = house.mlsListingId && house.mlsOrg?.mlsOrgHas74;
    house.provided = getProviderText(
        house.mlsOrg?.cardTemplate || house.mlsOrg?.template,
        house
    );
    house.soldPrice = house.isProtected
        ? '$ ****'
        : numberFormat(house.soldPrice, null, 2, '$');
    house.price = house.isProtected
        ? '$ ****'
        : numberFormat(house.price, null, 2, '$');
    house.address = house.isProtected ? 'Address Not Disclosed' : house.address;
    const mls = userState.mlsList?.find?.(
        (item) => item.id === house.mlsOrg.id
    );
    if (mls) {
        house.showSoldPrice = mls.showSoldPrice;
    }
}
