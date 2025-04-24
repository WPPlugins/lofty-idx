<template>
    <div class="lofty-sort-group">
        <span class="group-label">Sort In-group:</span>
        <singleSelect
            :options="options"
            :initial-condition="[layout]"
            @update:condition="onChange"
            class="sort-select-list"
        ></singleSelect>
    </div>
</template>

<script setup>
import { ref, defineProps } from "vue";
import singleSelect from "./components/singleSelect.vue";

const props = defineProps({
    options: {
        type: Array,
        default: () => {
            return [];
        }
    },
    defaultSort: {
        type: String,
        default: 'RELEVANCE'
    }
})

const emits = defineEmits(['change']);
const layout = ref(props.defaultSort);

watch(()=>props.defaultSort,(val,oldVal)=>{
    if(val !== oldVal){
        layout.value=val;
        emits('change', layout.value);
    }
})

const onChange = (val) =>{
   layout.value=val[0];
   emits('change', layout.value);
}

</script>

<style lang="scss">
.lofty-sort-group{
    display: flex;
    margin-right: 10px;
    align-items: center;
    .sort-select-list{
        border: none;
        padding: 0px;
        .lofty-menu{
            min-width: 200px;
            top: 25px !important;
            height: fit-content;
        }
        .input_container{
            display: none;
        }
    }
    .group-label{
        color: #757575;
        margin-right: 5px;
    }
}
</style>