<template>
  <div class="lofty-img-upload">
    <div v-if="model" class="img-wrapper">
      <img :src="model" alt="" :style="{ objectFit: fit }">
      <div class="img-btn edit" @click="selectImg">
        <span class="lofty_iconfont lofty-icon-Shape"></span>
      </div>
      <div class="img-btn delete" @click="model = ''">
        <span class="lofty_iconfont lofty-icon-delete2"></span>
      </div>
      <Loading v-if="showLoading" :loading="showLoading" />
    </div>
    <div v-else class="upload-wrapper">
      <Loading v-if="showLoading" :loading="showLoading" />
      <div v-else>
        <div class="lofty_iconfont lofty-icon-plus_01"></div>
        <div class="upload-text">Upload Image</div>
        <div class="upload-tip">{{ tip }}</div>
        <label for="fileInput"></label>
      </div>
    </div>
    <input id="fileInput" ref="fileInput" type="file" @change="fileChange" accept="image/png, image/jpeg, image/gif, image/jpg"/>
  </div>
</template>

<script setup>
import http from "@/api";
import Loading from "@/components/loading/index.vue";
import { showToast } from "@/admin/ui/constant.js";
const props = defineProps({
  // 上传区提示文案,默认沿用原尺寸提示
  tip: {
    type: String,
    default: '(1440×900)',
  },
  // 文件大小上限(MB),0 表示不限制
  maxSize: {
    type: Number,
    default: 0,
  },
  // 预览图 object-fit,默认 cover(兼容原行为)
  fit: {
    type: String,
    default: 'cover',
  },
  // 外部驱动的加载态(如父级拉取回显数据时),为 true 时只显 loading、不显空态占位
  loading: {
    type: Boolean,
    default: false,
  },
})
const { tip } = toRefs(props)
const model = defineModel()
const fileInput = useTemplateRef('fileInput')
function selectImg() {
  fileInput.value.click()
}

const uploading = ref(false)
// 上传中或外部 loading 任一为真即展示 loading
const showLoading = computed(() => uploading.value || props.loading)
function fileChange() {
  const file = fileInput.value.files[0]
  if (!file) {
    return
  }
  if (props.maxSize && file.size > props.maxSize * 1024 * 1024) {
    showToast(`Image must be smaller than ${props.maxSize}MB.`, { duration: 3000, err: true })
    fileInput.value.value = ''
    return
  }
  const reader = new FileReader();
  uploading.value = true;
  reader.onload = async (e)=> {
    const base64String = e.target.result;
    const res = await http.post('/wp-plugin/evaluation/upload-aws/image', {
      data: {
        base64File: base64String.split(",")[1]
      }
    })
    if(res.status.code === 0) {
      model.value = res.data
    }
    uploading.value = false
  };
  reader.readAsDataURL(file);
}
</script>
<style scoped lang="scss">
.lofty-img-upload {
  width: 280px;
  height: 160px;
  margin-top: 10px;
  .img-wrapper {
    width: 100%;
    height: 100%;
    position: relative;
    display: flex;
    align-items: center;
    img {
      position: absolute;
      width: 100%;
      height: 100%;
      object-fit: cover;
      z-index: 1;
      border: solid 1px #E0E0E0;
    }
    .img-btn {
      width: 30px;
      height: 30px;
      border-radius: 4px;
      box-shadow: 0 1px 5px 0 rgba(0, 0, 0, 0.2);
      background: #fff;
      z-index: 2;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      display: none;
      .lofty_iconfont {
        color: rgba(148, 148, 148, 1);
      }
    }
    .edit {
      margin-left: auto;
      margin-right: 10px;
      &:hover {
        .lofty_iconfont {
          color: rgba(56, 88, 233, 1);
        }
      }
    }
    .delete {
      margin-left: 10px;
      margin-right: auto;
      &:hover {
        .lofty_iconfont {
          color: rgba(204, 24, 24, 1);
        }
      }
    }
    &:hover {
      .img-btn {
        display: flex;
      }
    }
  }
  .upload-wrapper {
    width: 100%;
    height: 100%;
    border: dashed 1px rgba(224, 224, 224, 1);
    text-align: center;
    cursor: pointer;
    color: rgba(198, 200, 209, 1);
    position: relative;
    label {
      cursor: pointer;
      position: absolute;
      top: 0;
      display: block;
      width: 100%;
      height: 100%;
    }
    .lofty_iconfont {
      font-size: 40px;
      margin-top: 40px;
    }
    .upload-text {
      margin-top: 30px;
      color: rgba(148, 148, 148, 1);
    }
    .upload-tip {
      margin-top: 10px;
      color: rgba(148, 148, 148, 1);
    }
  }
  #fileInput {
    display: none;
  }
}
</style>