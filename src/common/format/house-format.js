import util from "@/util/index.js";
import numberFormat from "./number-format.js";
import { userState } from "@/common/sign-log/user.js";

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
    if (area > 0) {
        return `${house.isProtected ?'***':numberFormat(area.toFixed(decimal))} ${unit}`;
    }
}

export const getBasic = function (data) {
    const { isProtected }  = data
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
            arr.push({ key: 'bed', text: isProtected ? '*** Bed':bedText })
        }
        if (bathText){
            arr.push({ key: 'bath', text: isProtected ? '*** Bath': bathText })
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

export function getHouseProtected(house) {
    const { soldProtected } = house.mlsOrg
    //soldProtected 0 neither show ，1 mask only active，2 mask only sold，3 mask all
    if (!userState.loginStatus.value || !userState.vowStatus.value) {
        let isSold = house.listingStatus === 'Sold';
        let isActive = house.listingStatus === 'Active';
        let isPending = house.listingStatus === 'Pending';
        return  ([1, 5, 7].indexOf(soldProtected) > -1 && isActive) ||
                ([2, 5, 6].indexOf(soldProtected) > -1 && isSold) ||
                ([4, 6, 7].indexOf(soldProtected) > -1 && isPending) ||
                soldProtected === 3
    }
    return false
}
export default function (house) {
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
    house.isProtected = getHouseProtected(house);
    house.basic = getBasic(house);
    house.showMls = house.mlsListingId && house.mlsOrg?.mlsOrgHas74
    house.provided = getProviderText(house.mlsOrg?.cardTemplate, house)
    house.soldPrice = house.isProtected ? '$ ****': numberFormat(house.soldPrice, null,2,'$');
    house.price = house.isProtected ? '$ ****' :numberFormat(house.price, null,2,'$');
    house.address = house.isProtected ? 'Address Not Disclosed' : house.address
    const mls = userState.mlsList.find(item => item.id === house.mlsOrg.id);
    if (mls) {
        house.showSoldPrice = mls.showSoldPrice;
    }

}
