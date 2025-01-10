<template>
  <aside class="sidebar">
    <nav class="menu-tree">
      <div
        v-for="(section, idx) in showMenuSections"
        :key="idx"
        :class="['menu-section']"
      >
        <div class="menu-header">
          <span>{{ section.title }}</span>
        </div>
        <ul class="submenu">
          <li
            v-for="(item, idx) in section.items"
            :key="idx"
            @click="menuItemClick(item)"
          >
            <span :class="{ active: item.component == currentMenu }">{{
              item.title
            }}</span>
          </li>
        </ul>
      </div>
    </nav>
  </aside>
</template>

<script setup>
import {
  getQueryField,
  setQueryField,
  findObjectByValue,
} from "@/admin/utils.js";
import { ref, onBeforeMount } from "vue";

const props = defineProps({ menuSections: Array });

let currentMenu = ref("");
const emit = defineEmits(["menuItemClick"]);
function menuItemClick(item) {
  setQueryField({ sub: item.path }, true);
  currentMenu.value = item.component;
  emit("menuItemClick", item);
}

onBeforeMount(() => {
  getShowMenuSections();
  initMenu();
});

let showMenuSections = ref([]);
function getShowMenuSections() {
  props.menuSections.forEach((menu, index) => {
    if (menu.visible != false) {
      const subMenus = menu?.items?.filter(
        (subMenu) => subMenu.visible != false
      );
      showMenuSections.value.push({ ...menu, items: [...subMenus] });
    }
  });
}

function initMenu() {
  const menuName = getQueryField("sub");
  let currentMenuItem =
    findObjectByValue(showMenuSections.value, menuName) ||
    showMenuSections.value?.[0]?.items?.[0];
  if (currentMenuItem) {
    currentMenu.value = currentMenuItem.component;
    menuItemClick(currentMenuItem);
  }
}

</script>

<style lang="scss" scoped>
@use "@/styles/common/variables" as *;
@use "@/styles/common/mixins" as *;

$sidebar-width: 150px;
$spacing-base: 10px;

.sidebar {
  flex-shrink: 0;
  width: $sidebar-width;
  background: $white;
  padding: 20px 16px;
  border-radius: $radius-large;
}

.menu-tree {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.menu-section {
  .menu-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    cursor: pointer;
    @include heading-lg;
    color: $gray-900;

    .lofty_iconfont {
      font-size: 12px;
      transition: transform $transition-duration $transition-timing;
      &.rotated {
        transform: rotate(90deg);
      }
    }
  }
  .submenu {
    max-height: max-content;
  }
}

.submenu {
  list-style: none;
  margin-left: 0;
  max-height: 0;
  overflow: hidden;
  transition: max-height $transition-duration ease-out;
  margin-top: 0;
  margin-bottom: 0;
  padding-top: 5px;

  li {
    padding: 5px 8px;
    margin: 0;
    > span {
      @include body-md;
      display: block;
      transition: color $transition-duration $transition-timing;
      color: $gray-700;
      cursor: pointer;
      &:hover {
        color: $color-theme;
      }
      &.active {
        color: $color-theme;
      }
    }
  }
}
</style>
