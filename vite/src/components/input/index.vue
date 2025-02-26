<template>
    <div
        class="input_container"
        @mouseenter="hovering = true"
        @mouseleave="hovering = false"
    >
        <slot name="prepend"></slot>
        <div class="input_wrap">
            <div class="search" @click="search" v-if="searchable">
                <span class="lofty_iconfont lofty-icon-quick-search-block"></span>
            </div>
            <input
                :ref="onRef"
                :value="value"
                class="input"
                :disabled="inputDisabled"
                :readonly="readonly"
                @focus="handleFocus"
                @blur="handleBlur"
                @change="handleChange"
                @input="handleInput"
                @compositionstart="handleCompositionStart"
                @compositionend="handleCompositionEnd"
                @keyup.enter="$emit('enter')"
                v-bind="$attrs"
            />
            <div class="clear" @click="clear" v-show="showClear">
                <span class="lofty_iconfont lofty-icon-clear_circle_outlined"></span>
            </div>
        </div>
        <slot name="append"></slot>
    </div>
</template>

<script>
export default {
    name: 'im-input',
    emits: [
        'update:value',
        'input',
        'change',
        'clear',
        'search',
        'focus',
        'blur'
    ],
    props: {
        textAlign: {
            validator: value =>
                ['left', 'right', 'center'].indexOf(value) !== -1,
            default: 'left'
        },
        value: [String, Number],
        disabled: {
            type: Boolean,
            default: false
        },
        readonly: {
            type: Boolean,
            default: false
        },
        searchable: {
            type: Boolean,
            default: false
        },
        clearable: {
            type: Boolean,
            default: false
        },
        customContainerClass: {
            type: String,
            default: ''
        },
        customInputClass: {
            type: String,
            default: ''
        }
    },
    data: function() {
        return {
            focused: false,
            isComposing: false,
            hovering: false,
            canChangeMoneyValue: true,
            inputRef: null
        };
    },
    computed: {
        inputDisabled() {
            return this.disabled;
        },
        showClear() {
            return (
                this.clearable &&
                !this.inputDisabled &&
                !this.readonly &&
                !!this.nativeInputValue &&
                (this.focused || this.hovering)
            );
        },
        nativeInputValue() {
            return this.value === null || this.value === undefined
                ? ''
                : String(this.value);
        }
    },
    watch: {
        nativeInputValue() {
            this.setNativeInputValue();
        }
    },
    mounted() {
        this.setNativeInputValue();
    },
    methods: {
        onRef(e) {
            this.inputRef = e;
        },
        //  Obtain input example 
        getInput() {
            return this.inputRef;
        },
        focus() {
            let input = this.getInput();
            input && input.focus();
        },
        blur() {
            let input = this.getInput();
            input && input.blur();
        },
        clear() {
            this.$emit('input', '');
            this.$emit('change', '');
            this.$emit('clear', '');
        },
        //  click search  button
        search() {
            this.$emit('search', this.value);
        },
        //  monitor focus
        handleFocus() {
            this.focused = true;
            this.$emit('focus');
        },
        //  monitor  blur
        handleBlur(e) {
            this.focused = false;
            this.$emit('blur', e.target.value);
        },
        //  monitor input
        handleInput(e) {
            if (this.isComposing) return;
            if (e.target.value === this.nativeInputValue) return;
            this.$emit('update:value', e.target.value);
            this.$emit('input', e.target.value);
            this.$nextTick(this.setNativeInputValue);
        },
        handleCompositionStart() {
            this.isComposing = true;
        },
        handleCompositionEnd($event) {
            if (this.isComposing) {
                this.isComposing = false;
                this.handleInput($event);
            }
        },
        handleChange($event) {
            let targetValue = $event.target.value;
            this.$emit('change', targetValue);
        },
        setNativeInputValue() {
            const input = this.getInput();
            if (!input) return;
            if (input.value === this.nativeInputValue) return;
            input.value = this.nativeInputValue;
        }
    }
};
</script>

<style lang="scss">
@use "@/styles/common/variables" as *;
.input_container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    height: 100%;
    position: relative;
    box-sizing: border-box;
    background: #fff;
    border: 1px solid $gray-600;
    border-radius: $radius-small;
    padding-left: 12px;
    &:hover,
    &:focus {
        border-color: $color-theme;
    }
    &.disabled {
        border: solid 1px #ebecf1;
        background: #f8f9fd;
        &.hover,
        &.focus {
            border: solid 1px #ebecf1;
        }
    }
    .input_wrap {
        position: relative;
        flex: 1 0 0;
        display: flex;
        height: 100%;
        .input {
            width: 100%;
            height: 100%;
            outline: none;
            border: 0 !important;
            box-shadow: none;
            border-radius: 0;
            background: transparent;
            box-sizing: border-box;
            font-size: 14px;
            min-height: 30px;
            margin: 0;
            &.left {
                text-align: left;
            }
            &.center {
                text-align: center;
            }
            &.right {
                text-align: right;
            }
            ::placeholder {
                line-height: normal;
            }
        }
        .search {
            width: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #cccccc;
            cursor: pointer;
        }
        .clear {
            position: absolute;
            z-index: 1;
            right: 0;
            top: 0;
            cursor: pointer;
            height: 100%;
            width: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #cccccc;
        }
    }
}

</style>
