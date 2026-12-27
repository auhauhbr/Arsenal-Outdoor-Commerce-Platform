<script setup lang="ts">
import { ChevronDown, Globe } from '@lucide/vue'
import { router, usePage } from '@inertiajs/vue3'
import { watchEffect } from 'vue'
import { languages, useStoreText, type Locale } from '../i18n'

const { preserveState = true } = defineProps<{ preserveState?: boolean }>()
const page = usePage<{ locale: Locale }>()
const { t } = useStoreText()
watchEffect(() => { document.documentElement.lang = page.props.locale })

function changeLanguage(event: Event) {
    const locale = (event.target as HTMLSelectElement).value
    router.get(page.url.replace(/^\/[^/?]+/, '/' + locale.toLowerCase()), {}, { preserveState, preserveScroll: true })
}
</script>

<template>
    <label class="language">
        <Globe :size="15" />{{ page.props.locale.toUpperCase() }}<ChevronDown :size="14" />
        <select :value="page.props.locale" :aria-label="t('language')" @change="changeLanguage">
            <option v-for="(label, code) in languages" :key="code" :value="code" :lang="code">{{ label }}</option>
        </select>
    </label>
</template>
