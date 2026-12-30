<template>
  <p v-if="ctaAttribution" class="lofty-cta-attribution" v-html="ctaAttribution"></p>
</template>

<script setup>
// WT-757: listing broker attribution placed next to a CTA button (NWMLS Rule 22).
// Content comes from store.ctaAttribution, which is only filled for whitelisted MLS
// (see isAttributionNextToCta in common/mls-compliance.js), so this renders nothing elsewhere.
import store from '../store.js';
const props = defineProps({ id: String });
const { ctaAttribution } = store[props.id];
</script>

<style lang="scss">
.lofty-cta-attribution {
  margin: 10px 0 0;
  // As prominent as the CTA buttons (GET IN TOUCH / Schedule a Tour): same font, bold, 16px, button black
  font-family: var(--lofty-font-bold);
  font-weight: 700;
  font-size: 16px;
  line-height: 1.5;
  color: #111;
  text-align: left;
  word-break: break-word;
}
</style>
