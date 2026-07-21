import '@/styles/global.scss'
import '@/admin/styles/common.scss'
import { createApp } from 'vue'
import App from './app.vue'
import PluginUpdate from "@/admin/common/PluginUpdate.vue";

createApp(App).mount('#app')
createApp(PluginUpdate).mount('#plugin-check')
