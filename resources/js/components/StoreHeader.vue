<script setup lang="ts">
import { ChevronDown, Globe, MapPin, Menu, Search, ShoppingCart, Tag, User, X } from '@lucide/vue'
import { router } from '@inertiajs/vue3'
import { ref } from 'vue'
import { useStore, type Panel } from '../gear'
import { languages, useStoreText } from '../i18n'
import Wordmark from './Wordmark.vue'

const emit = defineEmits<{ open: [panel: Panel] }>()
const query = defineModel<string>({ required: true })
const page = useStore()
const { t } = useStoreText()
const announced = ref(!sessionStorage.getItem('announcementClosed'))

function dismiss() {
    announced.value = false
    sessionStorage.setItem('announcementClosed', '1')
}

function changeLanguage(event: Event) {
    const locale = (event.target as HTMLSelectElement).value
    router.get(page.url.replace(/^\/[^/?]+/, '/' + locale.toLowerCase()), {}, { preserveState: true, preserveScroll: true })
}
</script>

<template>
    <a class="skip" href="#main">{{ t('skip') }}</a>
    <div v-if="announced" class="announcement">
        <button @click="emit('open', page.props.departments.find(item => item.slug === 'camping') ?? 'sale')">{{ t('announcement') }}</button>
        <button :aria-label="t('close')" class="icon" @click="dismiss"><X :size="18" /></button>
    </div>
    <div class="utility">
        <div class="wrap flex items-center">
            <span class="inline-flex items-center gap-2 mr-auto"><MapPin :size="15" />{{ t('store') }}</span>
            <button @click="emit('open', 'about')">{{ t('about') }}</button>
            <button @click="emit('open', 'help')">{{ t('help') }}</button>
            <label class="language">
                <Globe :size="15" />{{ page.props.locale.toUpperCase() }}<ChevronDown :size="14" />
                <select :value="page.props.locale" :aria-label="t('language')" @change="changeLanguage">
                    <option v-for="(label, code) in languages" :key="code" :value="code" :lang="code">{{ label }}</option>
                </select>
            </label>
        </div>
    </div>
    <header class="masthead">
        <div class="wrap main-row">
            <button class="menu-trigger" :aria-label="t('departments')" @click="emit('open', 'departments')"><Menu /></button>
            <Wordmark />
            <form role="search" class="search" @submit.prevent="emit('open', 'search')">
                <input v-model="query" type="search" :placeholder="t('placeholder')" :aria-label="t('search')" maxlength="100">
                <button :aria-label="t('search')"><Search :size="22" /></button>
            </form>
            <div class="actions flex items-center">
                <button :aria-label="t('account')" @click="emit('open', 'account')"><User /><span>{{ t('account') }}</span></button>
                <button :aria-label="t('cart')" @click="emit('open', 'cart')"><ShoppingCart /><span>{{ t('cart') }}</span></button>
            </div>
        </div>
        <nav class="department-nav" :aria-label="t('departments')">
            <div class="wrap flex justify-between">
                <button v-for="item in page.props.departments" :key="item.slug" @click="emit('open', item)">{{ item.name }}</button>
                <button class="sale" @click="emit('open', 'sale')"><Tag :size="16" />{{ t('sale') }}</button>
            </div>
        </nav>
    </header>
</template>
