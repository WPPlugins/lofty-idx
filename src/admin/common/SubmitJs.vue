<template>
    <div class="lofty-js-setting">
        <label>ON SUBMIT JS <span class="tip">{{desc}}</span></label>
        <textarea v-model="model" placeholder="Please input your js code" class="lofty-textarea" rows="5"></textarea>
    </div>
</template>

<script setup>
const { desc } = defineProps({desc: String})
const model = defineModel()
</script>

<style scoped lang="scss">
.lofty-js-setting {
    label{
        font-size: 14px;
        color: #2F2F2F;
        font-weight: 700;
        display: block;
        margin-bottom: 10px;
    }
    .tip{
        color: #757575;
        font-size: 12px;
        font-weight: 400;
        margin-left: 5px;
    }
    .lofty-textarea{
        resize: none;
        padding: 5px;
    }
}
</style>