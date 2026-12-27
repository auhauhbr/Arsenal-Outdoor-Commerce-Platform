<script setup lang="ts">
import { useStore } from '../gear'
import { useStoreText } from '../i18n'
const page = useStore()
const { t } = useStoreText()
</script>

<template>
    <a :href="page.component === 'Home' ? '#top' : '/' + page.props.locale.toLowerCase()" class="wordmark" :aria-label="'Arsenal — ' + t('home')">
        <img src="/mark.svg" alt="" width="58" height="40">Arsenal
    </a>
</template>
