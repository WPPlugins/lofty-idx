export function isValidValue(value) {
    const validArray = Array.isArray(value) && value.length > 0
    const validObject = Object.prototype.toString.call(value) === "[object Object]" && Object.keys(value).length > 0
    const validString = typeof value === 'string' && value.length > 1   // exclude value like ','
    const validBoolean = typeof value === 'boolean' && value
    return validArray || validObject || validString || validBoolean
}