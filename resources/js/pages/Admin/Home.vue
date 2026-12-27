<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../components/AdminLayout.vue'
import { useStoreText } from '../../i18n'

const { t } = useStoreText()
</script>

<template>
    <Head :title="t('administration') + ' — Arsenal'" />
    <AdminLayout>
        <h1 class="admin-title">{{ t('administration') }}</h1>
    </AdminLayout>
</template>

<style scoped>
h1.admin-title { font-size: clamp(32px, 4vw, 48px); margin: 16px 0 0; padding-bottom: 24px; border-bottom: var(--line); }
</style>
