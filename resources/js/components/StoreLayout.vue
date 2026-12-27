<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { ref, useTemplateRef, watchEffect } from 'vue'
import { useStore, type Panel } from '../gear'
import StoreHeader from './StoreHeader.vue'
import StoreFooter from './StoreFooter.vue'
import StoreDialog from './StoreDialog.vue'

const page = useStore()
const query = ref('')
const dialog = useTemplateRef('dialog')
watchEffect(() => { document.documentElement.lang = page.props.locale })
watchEffect(() => { query.value = page.props.selection?.q ?? '' })

function open(panel: Panel) {
    const catalog = '/' + page.props.locale.toLowerCase() + '/catalog'
    if (panel === 'search' || panel === 'catalog' || panel === 'sale') {
        const params = panel === 'sale' ? { sale: 1 } : panel === 'search' && query.value.trim() ? { q: query.value.trim() } : {}
        router.get(catalog, params)
    } else if (typeof panel === 'object' && 'slug' in panel) {
        router.get(catalog + '/' + panel.slug)
    } else {
        dialog.value?.open(panel)
    }
}
</script>

<template>
    <div id="top">
        <StoreHeader v-model="query" @open="open" />
        <main id="main" tabindex="-1">
            <slot :open="open" />
        </main>
        <StoreFooter @open="open" />
        <StoreDialog ref="dialog" @navigate="open" />
    </div>
</template>
