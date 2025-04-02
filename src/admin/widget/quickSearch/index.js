import '@/styles/global.scss'
import '@/admin/styles/common.scss'
import { createModule } from '@/module';
import { createApp } from 'vue'
import App from './app.vue';

window.loftyWidgetAdminRender = function () {
    const modules = document.querySelectorAll('.lofty-admin-widget-quick-search')
    if(modules.length > 0){
        modules.forEach(m => {
            const moduleId = m.getAttribute('id');
            const module = createModule(moduleId);
            const initData = module.getModuleData() || {};
            const { id, $ } = module
            const $el = $('#admin-app')
            if(!$el.__vue_app__) {   // 防止重复挂载
                createApp(App, { id, initData }).mount($el)
            }
        })
    }
}

setTimeout(()=>{
    // 为了初始化渲染已有的widget
    loftyWidgetAdminRender()
}, 3000)

