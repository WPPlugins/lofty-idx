export const showLoading = (container,options={}, LoadingComp=null) => {
  if(!container){
    container = document.body
  }
  const div = document.createElement("div");
  div.classList.add("lofty-loading-parent");
  div.style.position = "absolute";
  div.style.width = "100%";
  div.style.height = "100%";
  div.style.top = 0;
  div.style.left = 0;
  div.style.right = 0;
  div.style.bottom = 0;
  div.style.zIndex = 1000;
  container.appendChild(div);

  // don't use dynamic import, because when vite build, backend render template will cause dynamic path 404
  if(LoadingComp){
    createApp(LoadingComp, { ...options }).mount(div);
  }

  return function () {
    const loadingParent = container.querySelector(".lofty-loading-parent");
    if (loadingParent) {
      loadingParent.__vue_app__.unmount();
      loadingParent.remove()
    }
  }
};

