import DateFormat from "@/common/format/date-format.js";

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