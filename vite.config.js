import { defineConfig } from 'vite'
import path from 'path'
import vue from '@vitejs/plugin-vue'
import AutoImport from 'unplugin-auto-import/vite'

// https://vite.dev/config/
export default defineConfig({
  server: {
    origin: 'http://127.0.0.1:5173',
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
})
