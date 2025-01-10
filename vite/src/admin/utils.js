import {isObject} from '@/util/index.js'

export const mergeDefaults=(obj={}, defaults={}, option={})=> {
    if(!isObject(obj)) return obj

    const result = { ...obj };

    for (const key in defaults) {
        if (Object.prototype.hasOwnProperty.call(defaults, key)) {
            // Only add the default value if the key doesn't exist in the input object
            if (!(key in obj) || (option.overrideEmpty && obj[key] !== undefined && !obj[key])) {
                result[key] = defaults[key];
            }
        }
    }

    return result;
}

export const deepCompare = (obj1, obj2) => {
    // Check if both are exactly the same object (including null)
    if (obj1 === obj2) return true;

    // Check if either is null or undefined
    if (obj1 == null || obj2 == null) return obj1 === obj2;

    // Check if they are different types
    if (typeof obj1 !== typeof obj2) return false;

    // Handle arrays
    if (Array.isArray(obj1) && Array.isArray(obj2)) {
        if (obj1.length !== obj2.length) return false;

        for (let i = 0; i < obj1.length; i++) {
            if (!deepCompare(obj1[i], obj2[i])) return false;
        }
        return true;
    }

    // Handle objects
    if (typeof obj1 === 'object') {
        // Get keys from both objects
        const keys1 = Object.keys(obj1);
        const keys2 = Object.keys(obj2);

        // Check if number of keys is the same
        if (keys1.length !== keys2.length) return false;

        // Check each key
        for (const key of keys1) {
            // Check if key exists in both objects
            if (!keys2.includes(key)) return false;

            // Recursively compare the values
            if (!deepCompare(obj1[key], obj2[key])) return false;
        }

        return true;
    }

    // For primitive values
    return obj1 === obj2;
};

// because wp shortcode attribute value can't contain square braces and quotes
// we need encode original json data, then on backend decode it
export function base64Encode(str) {
    // Convert the string to a Uint8Array
    const bytes = new TextEncoder().encode(str);

    // Convert the Uint8Array to a binary string
    let binary = '';
    for (let i = 0; i < bytes.length; i++) {
        binary += String.fromCharCode(bytes[i]);
    }

    // Encode the binary string to base64
    return btoa(binary);
}

export const findChanges = (obj1, obj2) => {
    const changes = {};
    if (!(typeof obj1 === 'object' && obj1 !== null && typeof obj2 === 'object' && obj2 !== null)) {
        return changes
    }
    for (let key in obj2) {
        if (typeof obj2[key] === 'object' && obj2[key] !== null) {
            if (Array.isArray(obj2[key])) {
                if (JSON.stringify(obj1[key]) !== JSON.stringify(obj2[key])) {
                    changes[key] = obj2[key];
                }
            } else {
                if (typeof obj1[key] === 'object' && obj1[key] !== null) {
                    const nestedChanges = findChanges(obj1[key], obj2[key]);
                    if (Object.keys(nestedChanges).length > 0) {
                        changes[key] = nestedChanges;
                    }
                } else {
                    changes[key] = obj2[key];
                }
            }
        } else {
            if (obj1[key] !== obj2[key]) {
                changes[key] = obj2[key];
            }
        }
    }
    for (let key in obj1) {
        if (!obj2.hasOwnProperty(key)) {
            changes[key] = null;
        }
    }

    return changes;
}

export function getQueryField(name, url) {
    url = url || window.location.search;
    url = url.substr(url.indexOf('?') + 1);
    if (name) {
        const reg = new RegExp(
            '(^|&)' + decodeURIComponent(name) + '=([^&]*)(&|$)'
        );
        const r = url.match(reg);
        return r !== null ? decodeURIComponent(r[2]) : '';
    } else {
        const map = {};
        if (url) {
            url = url.split('&');
            for (let i = 0, len = url.length; i < len; i++) {
                const nv = url[i].split('=');
                map[decodeURIComponent(nv[0])] = decodeURIComponent(nv[1]);
            }
        }
        return map;
    }
}
export function setQueryField(fields = {}, url, replace) {
    if (url === true) {
        replace = true;
        url = window.location.href;
    } else if (!url) {
        url = '';
        replace = false;
    }
    if (fields) {
        let param = '';
        // eslint-disable-next-line no-unused-vars
        for (let field in fields) {
            let value = fields[field];
            field = encodeURIComponent(field);
            if (!value) {
                url = url.replace(
                    new RegExp(
                        '([?&]' +
                            field +
                            '=[^&]+$)|((?![?&])' +
                            field +
                            '=[^&]+&)'
                    ),
                    ''
                );
            } else {
                value = encodeURIComponent(value);
                const reg = new RegExp('([?&]' + field + '=)([^&]+)');
                if (reg.test(url)) {
                    url = url.replace(reg, '$1' + value);
                } else {
                    param = param + '&' + field + '=' + value;
                }
            }
        }
        url = param
            ? url + (url.indexOf('?') === -1 ? '?' : '&') + param.substr(1)
            : url;
    }
    if (replace) {
        window.history.replaceState(null, null, url);
    }
    return url;
}

export function findObjectByValue(arr, targetValue) {
    let result = null;
    for (let item of arr) {
      if (typeof item === 'object' && item !== null) {
        for (let key in item) {
          const value = item[key];
          if (typeof value === 'object' && value !== null) {
            result = findObjectByValue([value], targetValue);
          } else if (value === targetValue) {
            result = item;
          }
          if (result !== null) {
            break;
          }
        }
      }
      if (result !== null) {
        break;
      }
    }
    return result;
  }