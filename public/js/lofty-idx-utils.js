// LoftyIdxUtils registered by backend, don't modify it.
function static_url(path = '') {
  // auto check dev/prod mode
  const dev_mode = ['127.0.0.1', 'localhost'].includes(location.hostname)
  if (path.startsWith('/')) {
    path = path.slice(1)
  }
  if (dev_mode) {
    return path
  }
  return LoftyIdxUtils.plugin_root_url + 'assets/' + path
}

function public_url(path = ''){
  if(path.startsWith('/')){
    path=path.slice(1)
  }
  return LoftyIdxUtils.plugin_root_url + 'public/' + path
}

function sleep(time = 500) {
  return new Promise(resolve => {
    setTimeout(resolve, time);
  });
}
async function getAsyncDom(params) {
  const {
    selector,
    doc = document,
    all = false,
    time = 300,
    max = 2000
  } = params;
  if (max <= 0) {
    return Promise.reject(`getAsyncDom  exceed max times: ${selector}`);
  }
  if (all) {
    let dom = doc.querySelectorAll(selector);
    if (dom.length > 0) {
      return dom;
    }
  } else {
    let dom = doc.querySelector(selector);
    if (dom) {
      return dom;
    }
  }

  await sleep(time);
  return getAsyncDom({ ...params, max: max - 1 });
}
Object.assign(LoftyIdxUtils, {
  static_url,
  public_url,
  getAsyncDom
})