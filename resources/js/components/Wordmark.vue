<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'
import { useStoreText, type Locale } from '../i18n'
const page = usePage<{ locale: Locale }>()
const { t } = useStoreText()
</script>

<template>
    <a :href="page.component === 'Home' ? '#top' : '/' + page.props.locale.toLowerCase()" class="wordmark" :aria-label="'Arsenal — ' + t('home')">
        <img src="/mark.svg" alt="" width="58" height="40">Arsenal
    </a>
</template>
