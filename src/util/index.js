import http from '@/api'
import axios from 'axios'
const scripts = {}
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
        el.className = 'lofty-toast';
        // Plain text: several callers pass a message from the backend (VRP-1750).
        el.textContent = text ?? '';
        document && document.body.appendChild(el);
        setTimeout(()=> {
            document.body.removeChild(el);
        }, delay)
    },
    isObject(obj) {
        return Object.prototype.toString.call(obj) === "[object Object]";
    },
    isArray(arr) {
        return Object.prototype.toString.call(arr) === "[object Array]";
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
    /**
     * getQueryParams 会把 "1" / "0" 这类值转成数字，比较 URL 开关参数时统一用本方法，
     * 避免 1 !== '1' 永远为 true 的问题（AM-634984）
     */
    isQueryFlag(value, flag) {
        return value !== undefined && value !== null && String(value) === String(flag);
    },
    getQueryParams() {
        const urlParams = new URLSearchParams(window.location.search);
        let obj = Object.fromEntries(urlParams.entries());
        for (let a in obj) {
            if(Object.hasOwnProperty.call(obj,a)){
                if(obj[a] === 'true' || obj[a] === 'false') {
                    obj[a] = obj[a] == 'true' ? true : false;
                }else if(!isNaN(Number(obj[a]))) {
                    obj[a]  = Number(obj[a]);
                }
            }
        }
        return obj;
    },
    setQueryField(fields, url, replace) {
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
                if (Object.hasOwnProperty.call(fields, field)) {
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
            }
            url = param
                ? url + (url.indexOf('?') === -1 ? '?' : '&') + param.substr(1)
                : url;
        }
        if (replace) {
            window.history.replaceState(null, null, url);
        }
        return url;
    },
    objectToQuery(obj) {
        let str = [];
        for(let key in obj){
            str.push(`${key}=${obj[key]}`);
        }
        return str.join('&');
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
    googleKey: '',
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
    safeReload() {
        if(getQueryParams().lofty_try) {
            return true;
        }
        setQueryField({lofty_try:1},window.location.href, true);
        window.location.reload()
        return false;
    }
}
export const {
    isMobile,
    setStorage,
    getStorage,
    debounce,
    throttle,
    isObject,
    getQueryParams,
    isQueryFlag,
    objectToQuery,
    setQueryField,
    safeReload
} = util
export default util