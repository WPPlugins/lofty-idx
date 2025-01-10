import util from "@/util/index.js";
import numberFormat from "./number-format.js";

export const getSqftText = function (house) {
    let [area, unit, decimal] = [house.sqft || 0, 'SqFt', 0];
    const { totalAvailableAcres } = house
    if(house.propertyType === 'Vacant Land') {
        area = totalAvailableAcres / (10890 * 4)
        unit = 'Acres'
        decimal = 2
    } else if(area === 0) {
        if(totalAvailableAcres >= 10890) {
            area = totalAvailableAcres / (10890 * 4)
            unit = 'Acres Lot'
            decimal = 2
        } else {
            area = totalAvailableAcres
            unit = 'Sqft Lot'
        }
    }
    if(area > 0) {
        return `${numberFormat(area.toFixed(decimal))} ${unit}`;
    }
}

export const getBasic = function (data) {
    if (data.commercialRealEstate) {
        const sqftUnit = data.sqft + 'SqFt'
        let sqft = '';
        if (sqftUnit) {
            sqft = (data.sqft > -1 ? data.sqft : '-') + sqftUnit;
        }
        return [sqft, data.lotSizeWithUnit, data.pricePerSqft];
    } else {
        let [bedText, bathText, sqftText] = ['', '', getSqftText(data)]
        if(data.bedrooms > 0) {
            bedText = data.bedrooms === 1 ? '1 Bed' : `${numberFormat(data.bedrooms)} Beds`;
        }
        if(data.bathrooms > 0) {
            bathText = data.bathrooms === 1 ? '1 Bath' : `${numberFormat(data.bathrooms)} Baths`;
        }
        let arr = [];
        if (bedText){
            arr.push({ key: 'bed', text: bedText })
        }
        if (bathText){
            arr.push({ key: 'bath', text: bathText })
        }
        if (sqftText){
            arr.push({ key: 'sqft', text: sqftText })
        }
        return arr;
    }
}
const escapeMap = {
    '&nbsp;': ' ',
    '&lt;': '<',
    '&gt;': '>',
    '&quot;': '"',
    '&amp;': '&',
    '&#10;': '\n',
    '&#9;': '\t',
    '&#39;': "'"
}
function getProviderText(template, info) {
    let templateStr = (template || "").replace(
        RegExp(/&(?:lt|gt|quot|amp|#39|#10|#9|nbsp);/, "g"),
        function (matcher) {
            return escapeMap[matcher];
        }
    );
    if(!templateStr) {
        return ''
    }
    let templateSentences = template.split("<br>");
    return templateSentences
        .map((templateSentence) => calcStringFromTemplate(templateSentence, info))
        .filter((v) => v)
        .join("\n");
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
            const fullText = curHasValue ? leftStr + infoText + rightStr : "";
            try {
                if (startIdx == 0) {
                    return preDelimiter + fullText;
                }
                if (!curHasValue) {
                    return "";
                }
                if (!preHasValue) {
                    // If the previous variable has no value ， then the middle connector do not
                    preDelimiter = "";
                }
                if (!preDelimiter && !leftStr) {
                    // There is no gap between the previous value
                    return (hasInfoValue ? " • " : "") + fullText;
                }
                return preDelimiter + fullText;
            } finally {
                preHasValue = curHasValue;
                hasInfoValue = hasInfoValue || curHasValue;
            }
        }
    );
    // all variable not exist, then not show the sentense
    return hasInfoValue ? ret : "";
}
export default function (house) {
    house.basic = getBasic(house);
    house.mlsLogo = util.isMobile ? (house.mlsOrg?.smallLogo || house.mlsOrg?.logo) : house.mlsOrg?.logo
    if(house.soldDate) {
        house.priceChange = house.price !== house.soldPrice
        if(house.soldPrice > house.price) {
            house.priceTrend = 'up'
        } else if(house.soldPrice < house.price) {
            house.priceTrend = 'down'
        }
        house.priceChangePercent = (100 * Math.abs(house.soldPrice - house.price) / house.price).toFixed(1)+'%';
    }
    house.price = numberFormat(house.price, null,2,'$')
    house.soldPrice = numberFormat(house.soldPrice, null,2,'$')
    house.showMls = house.mlsListingId && house.mlsOrg?.mlsOrgHas74
    house.provided = getProviderText(house.mlsOrg?.cardTemplate, house)
}
