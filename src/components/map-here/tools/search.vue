<template>
    <div v-if="!isMobile" v-show="!hideMapAreaButton" class="lofty-search">
        <span class="search-text" @click="handler">Redo Search On Map Area</span>
    </div>
    <div v-else class="lofty-search">
      <span v-show="!hideMapAreaButton" class="search-text" @click="handler">Search this area</span>
      <span v-show="!hideMapAreaButton" class="split-line"></span>
      <span class="change-grid" @click="showList">
        <i class="lofty_iconfont lofty-icon-grid-fill"></i>
        <span>Grid</span>
      </span>
    </div>
</template>

<script>

export default {
    inject: ['store', 'isMobile'],
    computed: {
      hideMapAreaButton() {
          return this.store.mapSyncList.value && this.store.mapSyncType.value === 'mapArea'
      },
    },
    methods: {
        handler() {
          this.store.mapSyncList.value = true;
          this.store.mapSyncType.value = 'mapArea';
          this.store.condition.location = {}
        },
        showList() {
          this.store.toggleMap()
        }
    }
};
</script>
<style lang="scss">
.map-tool.lofty-search {
    bottom: 30px;
    left: 50%;
    transform: translateX(-50%);
    padding: 11px 20px;
    background-color: white;
    font-size: 14px;
    color: #797e8b;
    box-shadow: 0 10px 15px 0 #1919181A;
    border-radius: 25px;
    display: flex;
    align-items: center;
    white-space: nowrap;
    .search-text {
      margin-right: 10px;
    }
    .split-line {
      width: 1px;
      background-color: #DADADA;
      height: 15px;
      margin: 0 10px;
    }
    .change-grid {
      display: flex;
      align-items: center;
      margin-left: 5px;
      .lofty-icon-grid-fill {
        margin-right: 5px;
      }
    }
}
</style>
