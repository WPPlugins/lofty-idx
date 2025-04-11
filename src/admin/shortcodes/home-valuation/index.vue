<template>
  <PageLayout title="Home Valuation" description="Provide a curated and dynamic home valuation experience, showcasing featured properties to enhance visibility, engage users, and drive lead generation effectively.">
    <template #button>
      <span v-if="copied">Copied!</span>
      <button v-else :class="['btn-save', { disable: !hasPermission }]" @click.prevent="onCopy">
        Copy to clipboard
      </button>
    </template>
    <MetaTags class="market-form-groups" ref="metaTags" v-model="metaTagHtml" isShortCode/>
    <StyleSetting class="market-form-groups" v-model="imgUrl"/>
    <StepConfig class="market-form-groups" ref="stepConfig" :imgUrl="imgUrl"/>
  </PageLayout>
</template>

<script setup>
import { ref, useTemplateRef} from "vue";
import { useCopy } from "@/hooks/useCopy.js";
import PageLayout from "@/admin/common/PageLayout.vue";
import StyleSetting from './style-setting.vue';
import StepConfig from "./step-config.vue";
import { userState } from "@/common/sign-log/user.js";
import MetaTags from "@/admin/common/MetaTags.vue";
import { base64Encode } from "@/admin/utils.js";

const imgUrl = ref('')
const stepConfig = useTemplateRef('stepConfig')
const metaTagHtml = ref('')
const metaTagsRef = useTemplateRef('metaTags')
const { copied, copyCode } = useCopy();
const hasPermission = ref(true)
function onCopy() {
  if(!userState.permission) {
    hasPermission.value = false
    return
  }
  const meta = base64Encode(metaTagsRef.value.getValueString());
  const { step1, step2, step3} = stepConfig.value.config;
  // 此处不能换行
  const shortcode = `[lofty_idx_home_valuation img_url="${imgUrl.value}" step1_title="${step1.title}" step1_desc="${step1.desc}" step1_placeholder="${step1.placeholder}" step1_button_text="${step1.buttonText}" step1_show_unit=${step1.showUnit} step2_title="${step2.title}" step2_desc="${step2.desc}" step2_name_required=${step2.nameRequired} step3_auto_valuation=${step3.autoValuation} step3_title="${step3.title}" step3_thank_you="${step3.thankYou}" meta="${meta}"]`
  copyCode(shortcode);
}
</script>
<style scoped lang="scss">

</style>