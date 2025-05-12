import DateFormat from "@/common/format/date-format.js";
import http from '@/api/index.js';

function toDate(str = ',') {
    const arr = str.split(',')
    if(arr[0]) {
        arr[0] = DateFormat('yyyy/MM/dd', +arr[0])
    }
    if(arr[1]) {
        arr[1] = DateFormat('yyyy/MM/dd', +arr[1])
    }
    return arr.join(',')
}

export const types = {
    Search: 'Search',
    QuickSearch: 'QuickSearch',
    FeaturedListings: 'FeaturedListings',
    SoldListings: 'SoldListings',
    MarketReport: 'MarketReport',
    HomeValuation: 'HomeValuation'
}
export const typeList = [
    { label: 'Search', value: 'Search'},
    { label: 'Quick Search', value: 'QuickSearch'},
    { label: 'Featured Listings', value: 'FeaturedListings'},
    { label: 'Sold Listings', value: 'SoldListings'},
    { label: 'Market Report', value: 'MarketReport'},
    { label: 'Home Valuation', value: 'HomeValuation'}
];

export const typeMap = typeList.reduce((pre, cur)=>{
    pre[cur.value] = cur.label;
    return pre;
}, {})

console.log('typeMap', typeMap)

export function formatShortConditions(conditions, dateFields) {
    const result = []
    conditions.forEach(condition => {
        const data = {};
        for(let key in condition.data) {
            if(dateFields.includes(key)) {
                data[`date_${key}`] = toDate(condition.data[key]);
            } else {
                data[key] = condition.data[key];
            }

        }
        result.push(data)
    })
    return result
}

export function saveShortCodeLog(type, content) {
    http.post('/admin/shortCodeLog/save', {
        data: {
            type,
            content
        }
    })
}

