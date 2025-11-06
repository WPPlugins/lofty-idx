import { defineConfig } from 'vite'
import path from 'path'
import vue from '@vitejs/plugin-vue'
import AutoImport from 'unplugin-auto-import/vite'
import dotenv from 'dotenv'

// import.meta.env.VITE_SOME_KEY
// https://vite.dev/config/
export default defineConfig(({mode,command})=>{
  const region = (process.env.REGION || 'US').toUpperCase();
   mode =  mode|| 'production';
   let envPath = path.resolve(__dirname, `./regions/${region}/.env.${mode}`);
   let LOFTY_IS_DEV = false;
   if(command == 'serve'){
    envPath = path.resolve(__dirname, `./.env`);
    LOFTY_IS_DEV = true;
   }
  const env = dotenv.config({path: envPath}).parsed;

  console.log('env==== ',region,mode, env,command);
  const version = `${require('./package.json').version}_${region}`;
  
  return {
    server: {
      host: true, // This will bind to all network interfaces
      port: 5173,
      strictPort: true,
      cors: true,
      hmr: {
        port: 5173
      }
    },
    define: {
      '_LOFTY_CURRENCY_SYMBOL_': JSON.stringify(env.LOFTY_CURRENCY_SYMBOL || '$'),
      '_LOFTY_VERSION_': JSON.stringify(version),
      '_LOFTY_IS_DEV_': JSON.stringify(LOFTY_IS_DEV),
    },
    plugins: [
        vue({
          template: {
            compilerOptions: {
              // 将 swiper-container 和 swiper-slide 标记为自定义元素
              isCustomElement: (tag) =>
                  tag === 'swiper-container' || tag === 'swiper-slide',
            },
          }
        }),
        AutoImport({
          imports: ['vue'], // auto import Vue API
          dts: true
        }),
    ],
    resolve: {
      alias: {
        '@': path.resolve(__dirname, 'src')
      },
    },
    css: {
      preprocessorOptions: {
        scss: {
          additionalData: `@use "@/styles/common/variables" as *; @use "@/styles/common/mixins" as *; @use "@/styles/media" as *;`,
          api: 'modern-compiler'
        }
      }
    },
    build: {
      // cssCodeSplit: false,
      manifest: true,
      rollupOptions: {
        input: {
          'listing': 'src/module/listing/index.js',
          'listing-detail': 'src/module/listing-detail/index.js',
          'feature-listing': 'src/module/feature-listing/index.js',
          'market-report': 'src/module/market-report/index.js',
          'home-valuation': 'src/module/home-valuation/index.js',
          'profile': 'src/module/profile/index.js',
          'widget-quick-search': 'src/module/widget-quick-search/index.js',
          'admin-search': 'src/admin/idx-pages/index.js',
          'admin-shortcodes': 'src/admin/shortcodes/index.js',
          'admin-customization': 'src/admin/customization/index.js',
          'admin-lead-setting': 'src/admin/leadCaptureSetting/index.js',
          'admin-widget-quick-search': 'src/admin/widget/quickSearch/index.js',
        },
        output: {
          entryFileNames: '[name].js',
          chunkFileNames: '[name].[hash].js',
          assetFileNames: (assetInfo) => {
            if (assetInfo.name.endsWith('.css')) {
              return '[name].css';
            }
            return '[name].[hash][extname]';
          },
          dir: './assets',
          manualChunks: function (id) {
            if(id.includes('node_modules') && (id.endsWith('js') || id.endsWith('ts'))) {
              return 'vendor'
            }
          }
        },
      }
    }
  }
});
