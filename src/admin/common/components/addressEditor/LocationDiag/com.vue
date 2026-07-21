<template>
    <Pop
    :allowClose="true"
    :onClose="onCancel"
    ref="pop"
    customClass="location-diag-popper-wrapper"
    >   
        <div class="location-diag-header">
            <span class="header-title">MAP SEARCH</span>
        </div>
        <div class="location-diag-content">
            <div class="location-search-title">Location</div>
            <div class="location-search">
                <inputSuggest
                :config="suggestConfig"
                @select="selectLocation"
                />
            </div>
            <div class="lofty-condition-map-container">
                <ConditionMap
                    :config="config"
                    :initial-condition="initialCondition"
                    @update:condition="updateCondition"
                    class="lofty-filter-block"
                    :fit-width="false"
                    :show-default-label="true"
                    ref="conditionMap"
                />
            </div>
        </div>
        <div class="location-footer">
            <button class="lofty-btn btn-cancel" @click="onCancel">Cancel</button>
            <button class="lofty-btn btn-save" @click="onClose">Ok</button>
        </div>
    </Pop>
</template>
<script setup>
import Pop from "@/components/pop/index.vue";
import ConditionMap from "./ConditionMap.vue";
import inputSuggest from './inputSuggest.vue';
import initStore from './store.js';

const popper =  useTemplateRef("pop");
const emit = defineEmits(["close"]);
const initialCondition = ref({});
const conditionMapRef = useTemplateRef("conditionMap");
const store = initStore({
  initialCondition: initialCondition.value,
  conditionChange(condition) {
    console.log("======conditionChange=======", condition, initialCondition.value)
  }
});

provide('store', store);

const suggestConfig = {
    "name": "location",
    "placeholder": "Search address to change the Map Center",
    "suggestionUrl": "/search/suggestions/listing/location",
}


const selectLocation = async (item)=>{
    console.log(item)
    conditionMapRef.value.setCenterPoint(item)

}

const onCancel = ()=>{
    emit("close")
}

const onClose = ()=>{
    console.log("======onSave=======",store.polygonPath.value)

    if(store.polygonPath.value && store.polygonPath.value.length > 0){
        emit("close", store.polygonPath.value)
    }else{
        emit("close")
    }
}

defineExpose({
    open: (mapPath)=>{
        if(mapPath && mapPath.length > 0){
            store.polygonPath.value = mapPath.map(item=>{
                // backward-compat: old shortcodes store mapPath as JSON strings
                if (typeof item === 'string') {
                    try {
                        return JSON.parse(item);
                    } catch (e) {
                        console.warn('[LocationDiag] Failed to parse legacy mapPath point, skipping:', item, e);
                        return null;
                    }
                }
                return item;
            }).filter(item => item !== null);
        }
        popper.value.open();
    }
})

</script>
<style  lang="scss">
.location-diag-popper-wrapper{
    background-color: #fff;
    border-radius: 4px;
    .location-diag-header{
        display: flex;
        justify-content: space-between;
        padding: 15px 20px;
        font-size: 16px;
        line-height: 1.2;
        border-bottom: 1px solid #e5e5e5;
        .header-title{
            font-weight: 600;
            color: #202437;
            text-transform: uppercase;
        }
        .lofty-close{
            font-size: 20px;
            cursor: pointer;
        }
    }
    .location-diag-content{
        padding: 20px 30px;
        width: 50vw;
    }
    .location-search-title{
        font-size: 14px;
        color: #515666;
        margin-bottom: 10px;
        font-weight: 600;
    }
    .location-footer{
        padding: 20px 30px;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        border-top: 1px solid #e5e5e5;
        .lofty-btn{
            padding: 7px 0;
            width: 100px;
            border-radius: 2px;
            outline: none;
            border: none;
            cursor: pointer;
            &.btn-cancel{
                color: #797e8b;
                background: transparent;
                &:hover{
                    background-color: #c6c8d11a;
                }
            }
            &.btn-save{
                background-color: #3858E9;
                color: #fff;
                &:hover{
                    background-color: #4F6CE1;
                }
            }
        }
    }
    .lofty-condition-map-container{
        height: 400px;
        margin-top: 10px;
   }
}
</style>