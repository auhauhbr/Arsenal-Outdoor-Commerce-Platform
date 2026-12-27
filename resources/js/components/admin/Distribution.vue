<script setup lang="ts">
import { computed } from 'vue'
import { useAdmin, type Group } from '../../admin'
import { useStoreText } from '../../i18n'

const props = defineProps<{ groups: Group[], title: string }>()
const { t } = useStoreText()
const { number } = useAdmin()
const rows = computed(() => props.groups.filter(group => group.total))
</script>

<template>
    <section class="sheet">
        <h2>{{ title }}</h2>
        <ul v-if="rows.length" tabindex="0" :aria-label="title">
            <li v-for="row in rows" :key="row.id">
                <span>{{ row.name }}</span>
                <div class="meter" aria-hidden="true"><div :style="{ width: row.total / rows[0].total * 100 + '%' }" /></div>
                <strong>{{ number.format(row.total) }}</strong>
            </li>
        </ul>
        <p v-else class="message">{{ t('noProducts') }}</p>
    </section>
</template>

<style scoped>
ul { display: grid; gap: 10px; max-height: 310px; overflow: auto; padding: 16px; }
li { display: grid; grid-template-columns: minmax(0, 38%) 1fr minmax(3ch, auto); align-items: center; gap: 14px; font-size: 14px; }
span { overflow-wrap: anywhere; }
strong { text-align: right; }
</style>
