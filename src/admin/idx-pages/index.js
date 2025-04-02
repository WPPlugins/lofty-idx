import '@/styles/global.scss'
import '@/admin/styles/common.scss'
import { createApp } from 'vue'
import App from './app.vue'
import PluginUpdate from "@/admin/common/PluginUpdate.vue";

createApp(PluginUpdate).mount('#plugin-check')
createApp(App).mount('#app')