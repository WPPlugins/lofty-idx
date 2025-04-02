<template>
    <StandardPage
        v-if="counts > 1"
        :totalPage="totalPage"
        @pageChange="pageChange"
        :pageSize="24"
        :noScroll="true"
        :pageNum="currPage"
    ></StandardPage>
</template>

<script setup>
import StandardPage from '@/components/pagination/standard.vue';
import store from './store.js'
const props = defineProps({ id: String })
const {
  currPage,
  totalPage,
  counts,
  searchList
} = store[props.id]
const pageChange = (data) =>{
  currPage.value = data.page
  searchList()
}
</script>