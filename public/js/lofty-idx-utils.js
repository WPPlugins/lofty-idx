// LoftyIdxUtils registered by backend, don't modify it.
function static_url(path = '') {
  // auto check dev/prod mode
  const dev_mode=['127.0.0.1', 'localhost'].includes(location.hostname)
  if(path.startsWith('/')){
    path=path.slice(1)
  }
  if(dev_mode){
    // serve from vite dir
    return LoftyIdxUtils.plugin_root_url + 'vite/' + path
  }
  return LoftyIdxUtils.plugin_root_url + 'assets/' + path
}

function public_url(path = ''){
  if(path.startsWith('/')){
    path=path.slice(1)
  }
  return LoftyIdxUtils.plugin_root_url + 'public/' + path
}

Object.assign(LoftyIdxUtils, {
  static_url,
  public_url
})