<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ChevronLeft, ChevronRight } from '@lucide/vue'
import { useAdmin } from '../../admin'
import { useStoreText } from '../../i18n'

defineProps<{ current: number, last: number, pageUrl: (value: number) => string }>()
const { number } = useAdmin()
const { t } = useStoreText()
</script>

<template>
    <nav v-if="last > 1" :aria-label="t('pages')">
        <Link v-if="current > 1" class="icon" :href="pageUrl(current - 1)" :aria-label="t('previousPage')"><ChevronLeft :size="18" /></Link>
        {{ t('page') }} {{ number.format(current) }} / {{ number.format(last) }}
        <Link v-if="current < last" class="icon" :href="pageUrl(current + 1)" :aria-label="t('nextPage')"><ChevronRight :size="18" /></Link>
    </nav>
</template>

<style scoped>
nav { display: flex; align-items: center; justify-content: center; gap: 16px; font-size: 14px; padding: 10px; }
.icon { border: var(--line); }
</style>
