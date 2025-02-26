<template>
  <PageLayout title="Home Valuation" description="Provide a curated and dynamic home valuation experience, showcasing featured properties to enhance visibility, engage users, and drive lead generation effectively.">
    <template #button>
      <span v-if="copied">Copied!</span>
      <button v-else :class="['btn-save', { disable: saving || !hasPermission }]" @click.prevent="onCopy">
        Copy to clipboard
      </button>
    </template>
    <StyleSetting class="market-form-groups" v-model="imgUrl"/>
    <StepConfig class="market-form-groups" ref="stepConfig" :imgUrl="imgUrl"/>
  </PageLayout>
</template>

<script setup>
import { ref } from "vue";
import { useCopy } from "@/hooks/useCopy.js";
import { base64Encode } from "@/admin/utils.js";
import PageLayout from "@/admin/common/PageLayout.vue";
import StyleSetting from './style-setting.vue';
import StepConfig from "./step-config.vue";
import { userState } from "@/common/sign-log/user.js";

const imgUrl = ref('')
const stepConfig = useTemplateRef('stepConfig')

const { copied, copyCode } = useCopy();
const saving = ref(false);
const hasPermission = ref(true)
async function onCopy() {
  if(!userState.permission) {
    hasPermission.value = false
    return
  }
  saving.value = true;
  const encodeConfig = base64Encode(JSON.stringify({
    imgUrl: imgUrl.value,
    config: stepConfig.value.config
  }));
  let shortcode = `[lofty_idx_home_valuation layout_config=${encodeConfig}]`;
  await copyCode(shortcode);

}
</script>
<style scoped lang="scss">

</style>