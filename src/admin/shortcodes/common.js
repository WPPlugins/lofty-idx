import DateFormat from "@/common/format/date-format.js";

export function getStringFromCondition(condition, dateFields) {
    let str = '';
    for(let key in condition) {
        // 因为shortCode会把大写转小写，所以, 要把key里面的所有大写字母 X 转化为 -x
        const newKey = key.replace(/([A-Z])/g, '-$1').toLowerCase();
        if (key === 'location') { // location是嵌套结构 需要扁平化一层，因为shortCode无法解析复杂的结构
            for(let place in condition.location) {
                const newPlace = place.replace(/([A-Z])/g, '-$1').toLowerCase();
                str += `location_${newPlace}="${(condition.location[place]).join('|')}" `;
            }
        } else if (dateFields.includes(key)) {
            str += `date_${newKey}="${toDate(condition[key])}" `;
        } else if (Array.isArray(condition[key])) {
            str += `list_${newKey}="${(condition[key]).join('|')}" `;
        } else if (typeof condition[key] !== 'object') {  // boolean or string
            str += `${newKey}="${condition[key]}" `;
        }
    }
    return str
}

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