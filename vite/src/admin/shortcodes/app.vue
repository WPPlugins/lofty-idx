<template>
  <div class="lofty-admin-container">
    <SideMenu :menuSections="Menus" @menuItemClick="menuItemClick" />
    <main class="main-content">
      <component :is="componentName" />
    </main>
  </div>
</template>

<script setup>
import { ref } from "vue";
import SideMenu from "@/admin/common/SideMenu.vue";
import { Menus } from "./menus/config";
import groupMenusMap from "./menus/index.js";

let componentName = ref('')
function menuItemClick(item) {
  componentName.value = groupMenusMap[item.component];
}
</script>

<style lang="scss" scoped>
@use "@/styles/common/variables" as *;
@use "@/styles/common/mixins" as *;
.lofty-admin-container {
  display: flex;
  gap: 20px;
  max-height: 100%;
  height: 100%;
  padding-top: 20px;
  box-sizing: border-box;
  .main-content{
    padding-right: 20px;
    flex: 1;
    display: flex;
    flex-direction: column;
  }
}
</style>
