<template>
  <div class="lofty-admin-page-container">
    <header>
      <h1>{{ title }}</h1>
      <p class="description">{{ description }}</p>
    </header>

    <div v-if="showHeader" class="header">
      <h2>Configuration</h2>
      <slot name="button"></slot>
    </div>

    <section class="configuration">
      <slot></slot>
    </section>
  </div>
</template>

<script setup>
const { showHeader, title, description } = defineProps({
  showHeader: {
    type: Boolean,
    default: true,
  },
  title: String,
  description: String,
})
</script>
<style scoped lang="scss">
.lofty-admin-page-container {
  display: flex;
  flex-direction: column;
  height: 100%;
  header {
    margin-bottom: 14px;
    > h1 {
      @include heading-xl;
      color: $gray-900;
      margin-top: 0
    }
    > p {
      @include body-md;
      color: $gray-700;
    }
  }
  .header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    height: 50px;
    box-sizing: border-box;
    padding: 13px 20px;
    border-bottom: 1px solid $gray-300;
    background: white;
    h2 {
      font-size: 16px;
      color: $gray-900;
    }
  }
  .configuration {
    background: white;
    flex: 1;
    overflow: auto;
  }
}
</style>
<style lang="scss">
.header {
  > button.btn-save {
    padding: 7px 25px;
    background-color: $color-theme;
    color: $white;
    border-radius: $radius-small;
    outline: none;
    border: none;
    cursor: pointer;
    &:hover {
      background-color: $color-theme-darker-10;
    }
    &.disable {
      opacity: 0.5;
      cursor: not-allowed;
    }
  }
}
.form-groups {
  padding: 22px 20px 20px;
  .form-group {
    display: flex;
    flex-direction: column;
    row-gap: 8px;
    margin-bottom: 20px;
    label {
      min-width: 100px;
      font-weight: 500;
      font-size: 11px;
      color: $gray-800;
    }
  }
}
</style>