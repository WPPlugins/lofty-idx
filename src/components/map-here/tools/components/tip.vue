<template>
    <div class="draw-tip">
        <p>Click and drag to draw your search
          <span class="cancel" @click="$emit('cancel')">
                Cancel</span>
        </p>
    </div>
</template>
<script>
export default {
    name: 'tip'
};
</script>
<style lang="scss">
.draw-tip {
    position: absolute;
    top: 0;
    width: 100%;
    background-color: rgba(32, 36, 55, 0.6);
    p {
        color: #fff !important;
        font-size: 14px;
        line-height: 40px !important;
        text-align: center;
        .cancel {
            border: 1px solid #ffffff;
            border-radius: 4px;
            font-size: 14px;
            line-height: 24px;
            padding: 5.5px 12px;
            margin-left: 20px;
            cursor: pointer;
        }
    }
}
</style>
