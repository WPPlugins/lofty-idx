import '@/styles/global.scss'
import '@/admin/styles/common.scss'
import {createApp} from 'vue'
import Page from './page.vue'
import PluginUpdate from "@/admin/common/PluginUpdate.vue";

createApp(PluginUpdate).mount('#plugin-check')
createApp(Page).mount('#app')