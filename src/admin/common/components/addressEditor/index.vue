<template>
    <div class="lofty-location-map">
        <searchSuggestion
            :config="config"
            :initial-condition="initialCondition"
            @update:condition="onChooseLocation"
            class="lofty-filter-block"
            :fit-width="false"
            :show-default-label="true"
        />
        <span class="plot-btn" @click="openMapDialog">Plot</span>
    </div>
</template>
<script setup>
import searchSuggestion from './suggestion.vue';
import LocationDiag from './LocationDiag/index.js';
const props = defineProps({
  config: {
    type: Object,
    default: ()=> ({})
  },
  initialCondition: {
    type: Object,
    default: ()=> ({})
  }
})
const emit = defineEmits(['update:condition']);



const onChooseLocation = (newVal)=>{
  if(newVal.mapPath){
    delete newVal.mapPath;
  }
  updateCondition(newVal)
}


const updateCondition = newVal => {
  emit('update:condition', newVal)
}


const openMapDialog = async()=>{
  let initialMapPath = props.initialCondition?.mapPath || [];
   let mapPath = await LocationDiag(initialMapPath);
   if(mapPath){
    updateCondition({mapPath});
   }
}



</script>
<style lang="scss" scoped>

.lofty-location-map {
    width: 100%;
    height: 100%;

   .plot-btn {
        position: absolute;
        top: 23px;
        right: 40px;
        transform: translateY(-50%);
        z-index: 2;
        color:#3B5CDE;
        cursor: pointer;
    }
}
</style>