import http from '@/api'
import axios from 'axios'
const scripts = {}
const prefixMethods = (function () {
    const methods = {},
        prefix = ['', 'webkit', 'moz', 'ms', 'o'];

    function getMethod(elem, method) {
        for (let i = 0, len = prefix.length; i < len; i++) {
            const md = elem[prefix[i] + method];
            if (!md) {
                return prefix[i] + method;
            }
            if (i === 0) {
                method = method.charAt(0).toUpperCase() + method.slice(1);
            }
        }
        return false;
    }

    return {
        run(elem, method) {
            method = method.charAt(0).toLowerCase() + method.slice(1);
            let md = methods[method];
            if (!md) {
                md = methods[method] = getMethod(elem, method);
            }
            if (md !== false) {
                return typeof elem[md] === 'function' ? elem[md]() : elem[md];
            }
        }
    };
})();
const util = {
    isMobile: !!navigator.userAgent.match(/iphone|ipad|ipod|android|windows phone/i) || document.documentElement.clientWidth <= 600,
    throttledRequest: () => {
        const CancelToken = axios.CancelToken;
        let source = null;
        let timer = null;
        return function (options) {
            if (source) {
                source.cancel();
            }
            if (timer) {
                clearTimeout(timer);
            }
            return new Promise((resolve, reject) => {
                timer = setTimeout(async () => {
                    source = CancelToken.source();
                    options.cancelToken = source.token;
                    if (typeof options === 'function') {
                        options = await options();
                    }
                    axios(options)
                        .then(res => resolve(res.data || res))
                        .catch(err => reject({ err, options }))
                        .finally(() => {
                            source = null;
                            timer = null;
                        });
                }, 200);
            });
        };
    },
    setStorage(key, value, expire = 1000 * 60 * 60 * 24 * 30) {
        localStorage.setItem(
            key,
            JSON.stringify({
                value,
                expire: expire ? Date.now() + expire : null,
            })
        );
    },
    getStorage(key) {
        const obj = localStorage.getItem(key);
        if (obj) {
            const { value, expire } = JSON.parse(obj);
            if (Date.now() > expire) {
                localStorage.removeItem(key);
                return null;
            } else {
                return value;
            }
        }
        return null;
    },
    modifyImgSrc(src, zip = false) {
        const size = util.isMobile() ? 600 : 1200;
        if (/\/(cdn|image|img).chime.me\//.test(src)) {
            let arr = src.split("/");
            let name = arr[arr.length - 1] || "";
            name = name.replace(/^(?:(?:w|h)\d+_)/, "");
            arr[arr.length - 1] = (zip ? "" : "w" + size + "_") + name;
            src = arr.join("/");
        }
        return src;
    },
    debounce(func, delay = 400) {
        let timer;
        return function () {
            let context = this;
            let args = arguments;
            clearTimeout(timer);
            return new Promise((resolve) => {
                timer = setTimeout(() => {
                    resolve(func.apply(context, args));
                }, delay);
            });
        };
    },
    throttle(fn, delay) {
        let last;
        let timer;
        delay || (delay = 250);
        return function () {
            let context = this;
            let args = arguments;
            let now = +new Date();
            if (last && now < last + delay) {
                clearTimeout(timer);
                const callback = function () {
                    last = now;
                    fn.apply(context, args);
                };
                timer = setTimeout(callback, delay);
            } else {
                last = now;
                fn.apply(context, args);
            }
        };
    },
    toast(text, delay = 1500) {
        let el = document.createElement('div');
        el.className = 'toast';
        el.innerHTML = text;
        document && document.body.appendChild(el);
        setTimeout(()=> {
            document.body.removeChild(el);
        }, delay)
    },
    isObject(obj) {
        return Object.prototype.toString.call(obj) === "[object Object]";
    },
    addScript(url, async = true, crossorigin = false) {
        if (url) {
            if (async) {
                if (scripts[url]) {
                    // If asynchronous loading has started , just return the loaded promise
                    return scripts[url];
                } else {
                    // Otherwise start loading
                    scripts[url] = new Promise(function (resolve) {
                        const script = document.createElement("script");
                        if (script.readyState) {
                            //IE
                            script.onreadystatechange = function () {
                                if (
                                    script.readyState === "loaded" ||
                                    script.readyState === "complete"
                                ) {
                                    script.onreadystatechange = null;
                                    resolve();
                                }
                            };
                        } else {
                            //Others
                            script.onload = function () {
                                resolve();
                            };
                        }
                        if (crossorigin === true) {
                            if (window.globalAlowCrossOrigin) {
                                script.setAttribute("crossorigin", "anonymous");
                            }
                        } else if (util.isObject(crossorigin)) {
                            for (let name in crossorigin) {
                                if (crossorigin.hasOwnProperty(name)) {
                                    script.setAttribute(name, crossorigin[name]);
                                }
                            }
                        }
                        script.async = true;
                        script.src = url;
                        document && document.body.appendChild(script);
                    });
                    return scripts[url];
                }
            } else {
                const script = document.createElement("script");
                if (crossorigin === true && window.globalAlowCrossOrigin) {
                    script.setAttribute("crossorigin", "anonymous");
                } else if (util.isObject(crossorigin)) {
                    for (let name in crossorigin) {
                        if (crossorigin.hasOwnProperty(name)) {
                            script.setAttribute(name, crossorigin[name]);
                        }
                    }
                }
                script.src = url;
                document && document.body.appendChild(script);
            }
        }
    },
    getValueByPath(obj, path, def) {
        path = path || '';
        const paths = path.split('.');
        let current = obj;
        let result;
        for (let i = 0, j = paths.length; i < j; i++) {
            const key = paths[i];
            if (!current) break;

            if (i === j - 1) {
                result = current[key];
                break;
            }
            current = current[key];
        }
        return result || def;
    },
    getQueryParams() {
        const urlParams = new URLSearchParams(window.location.search);
        let obj = Object.fromEntries(urlParams.entries());
        for (let i=0; i<obj.length; i++) {
            let a = obj[i];
            if(a === 'true' || a === 'false') {
                obj[i] = a == 'true' ? true : false;
            }else if(!isNaN(parseFloat(a))) {
                obj[i]  = parseFloat(a);
            }
        }
        return obj;
    },
    objectToQuery(obj) {
        let str = [];
        for(let key in obj){
            str.push(`${key}=${obj[key]}`);
        }
        return str.join('&');
    },
    isObjectSame(obj, compareObj, strit = false, excludeKeys = []) {
        if (strit) {
            return JSON.stringify(obj) === JSON.stringify(compareObj);
        } else {
            let flag = false;
            const keys = Object.keys(obj || {}).sort();
            const compareKeys = Object.keys(compareObj || {}).sort();
            if (JSON.stringify(keys) === JSON.stringify(compareKeys)) {
                let newFlag = true;
                keys.forEach(key => {
                    if (!excludeKeys.includes(key)) {
                        if (typeof obj[key] === 'object') {
                            if (
                                !util.isObjectSame(
                                    obj[key],
                                    compareObj[key],
                                    false,
                                    excludeKeys
                                )
                            ) {
                                newFlag = false;
                            }
                        } else {
                            if (obj[key] !== compareObj[key]) {
                                newFlag = false;
                            }
                        }
                    }
                });
                if (newFlag) {
                    flag = true;
                }
            }
            return flag;
        }
    },
    async getMapPs() {
        if(!util.googleKey) {
            const res = await http.get("/search/hjNbrConfig/suggestion-keys")
            util.googleKey = res.googleKey
        }
        if (!util.mapPs) {
            util.mapPs = util.addScript('//maps.googleapis.com/maps/api/js?key=' + util.googleKey + '&libraries=places').then(()=>{
                return window.google.maps;
            })
        }
        return util.mapPs;
    },
    getHereMapPs() {
        if (!util.hereMapPs) {
            util.hereMapPs = Promise.all([
                http.get("/listing-crm/here-api/systemSettings").then(res => res.data),
                import('@here/maps-api-for-javascript/bin/mapsjs.bundle.harp.js')
            ]).then(([token, here]) => {
                window.H = here.default;
                let platform = new window.H.service.Platform({
                    apikey: "-",
                    headers: {
                        Authorization: `Bearer ${token}`
                    }
                });
                class CustomProvider extends H.map.provider.RemoteTileProvider {
                    constructor(options) {
                        super(options);
                        this.style = options.style;
                    }
                    requestInternal(x, y, level, onSuccess, onError) {
                        let url = `https://maps.hereapi.com/v3/base/mc/${level}/${x}/${y}/jpeg?lang=fr&lang2=en&style=${this.style}&size=512`;
                        const req = new XMLHttpRequest();
                        req.open("GET", url, true);
                        req.setRequestHeader('Authorization', `Bearer ${token}`);
                        req.responseType = "blob";
                        req.onload = (event) => {
                            const blob = req.response; // Note: not req.responseText
                            if (blob) {
                                const img = new Image();
                                var imgUrl = URL.createObjectURL(blob);
                                img.src = imgUrl;
                                onSuccess(img);
                            }
                        };
                        req.send(null);
                        return {
                            cancel: () => {
                                req.abort(); // Request cancel
                            }
                        };
                    }
                    providesRasters() {
                        return true;
                    }
                }
                function createMapLayer(style) {
                    var provider = new CustomProvider({
                        style: style,
                        engineType: window.H.Map.EngineType['HARP']
                    });
                    provider.setStyleInternal(new H.map.render.harp.Style({}));
                    return new H.map.layer.TileLayer(provider);
                }
                return {
                    platform,
                    H: window.H,
                    baseLayer: createMapLayer('explore.day'),
                    satelliteLayer: createMapLayer('explore.satellite.day')
                };
            });
        }
        return util.hereMapPs;
    },
    observeElementInViewport(element,cb) {
        const findInviewDom = (entries)=> {
            entries.forEach(entry=> {
                if (entry.isIntersecting) {
                    cb()
                }
            });
        }
        let observer = new IntersectionObserver(findInviewDom, {
            root: null,
            threshold: 0
        });
        observer.observe(element);
    },
    call(handler, context) {
        if (!handler) return ;
        try {
            let args = [].slice.call(arguments, 2);
            if (this.isFunction(handler)) {
                return handler.apply(context, args);
            } else {
                context = handler.context || context;
                args = (handler.args || []).concat(args);
                if (
                    this.isString(handler) ||
                    this.isString((handler = handler.handler))
                ) {
                    handler = context ? context[handler] : null;
                }
                if (this.isFunction(handler)) {
                    return handler.apply(context, args);
                }
            }
        } catch (err) {
            console.error('util.call', err);
            util.error(err, {
                info: 'Callback'
            });
            return false;
        }
    },
    isFunction(func) {
        return Object.prototype.toString.call(func) === "[object Function]" || Object.prototype.toString.call(func) === "[object AsyncFunction]"
    },
    isString(str) {
        return Object.prototype.toString.call(str) === "[object String]";
    },
    isFullScreen() {
        let isFullScreen = prefixMethods.run(document, 'isFullScreen');
        if (!isFullScreen) {
            isFullScreen = prefixMethods.run(document, 'fullScreen');
        }
        return !!isFullScreen;
    },
    findRootNodeWithSelector(node, selector) {
        let currentNode = node; // Initial node is the provided DOM node
        while (currentNode.parentNode) {
            currentNode = currentNode.parentNode;
            if (currentNode.matches && currentNode.matches(selector)) {
                console.log('Root Node Found:', currentNode);
                return currentNode;
            }
        }
        console.warn('Root Node not found for selector:', selector);
        return node; // Return null or any other appropriate value if no matching root node is found
    },
    getTimeZone() {
        function padZero(num, length = 2) {
            return num.toString().padStart(length, '0');
        }
        let offset = new Date().getTimezoneOffset();
        let hours = Math.floor(Math.abs(offset) / 60);
        let minutes = Math.abs(offset) % 60;
        let sign = offset > 0 ? '-' : '+';
        return 'GMT' + sign + padZero(hours) + padZero(minutes, 2);
    },
    onceCall(fn) {
        let called = false;
        return function(...args) {
            if (!called) {
                called = true;
                return fn(...args);
            }
        };
    },
    closest(ele, selector) {
        if (!ele) return null;
        let parentEle = ele.parentNode;
        if (!parentEle) return null;
        let selectorEles = [];
        while (!(selectorEles = parentEle.querySelectorAll(selector)).length) {
            ele = parentEle;
            parentEle = parentEle.parentNode;
            if (!parentEle) return null;
        }
        if (selectorEles.length) {
            for (let i = 0, len = selectorEles.length; i < len; i++) {
                const selectorEle = selectorEles[i];
                if (ele === selectorEle) {
                    return ele;
                }
            }
            return null;
        } else {
            return null;
        }
    },
    executeSubmitJS(jsCode){
        if(jsCode){
            try {
                let func = new Function('', jsCode);
                func();
            } catch (error) {
                console.error('Error executing JS code:', error);
            }
        }
    },
    googleKey: ''
}
export const {
    isMobile,
    setStorage,
    getStorage,
    debounce,
    throttle,
    isObject,
    getQueryParams,
    objectToQuery
} = util

export default util