<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { ArrowRight, ChevronRight } from '@lucide/vue'
import { computed } from 'vue'
import StoreLayout from '../components/StoreLayout.vue'
import CategoryStrip from '../components/CategoryStrip.vue'
import ProductShelf from '../components/ProductShelf.vue'
import { useStore, type Product } from '../gear'
import { useStoreText } from '../i18n'

defineProps<{ featured: Product[], arrivals: Product[], camp: Product[] }>()
const page = useStore()
const { t } = useStoreText()
const highlights = computed(() => page.props.departments.filter(item => item.highlight))
</script>

<template>
    <Head :title="'Arsenal | ' + t('title')" />
    <StoreLayout v-slot="{ open }">
        <section class="hero">
            <img class="hero-image" src="/images/lake.webp" alt="" fetchpriority="high" width="2172" height="724">
            <div class="hero-copy">
                <p class="eyebrow">{{ t('event') }}</p>
                <h1>{{ t('discount') }}</h1>
                <p class="tagline">{{ t('tagline') }}</p>
                <button class="primary" @click="open('sale')">{{ t('deals') }}<ArrowRight :size="20" /></button>
            </div>
        </section>
        <CategoryStrip @select="open" />
        <ProductShelf :products="featured" :arrivals="arrivals" @view="open" />
        <section v-if="highlights.length" class="wrap highlights">
            <div class="section-head"><h2>{{ t('highlights') }}</h2></div>
            <div class="highlight-grid grid">
                <button v-for="item in highlights" :key="item.slug" @click="open(item)">
                    <img :src="item.highlight!" alt="" loading="lazy" width="624" height="624">
                    <span>{{ item.name }}<ChevronRight /></span>
                </button>
            </div>
        </section>
        <section class="wrap heritage">
            <img src="/images/cabin.webp" alt="" loading="lazy" width="624" height="624">
            <div>
                <p class="eyebrow">{{ t('heritage') }}</p>
                <h2>{{ t('motto') }}</h2>
                <button @click="open('about')">{{ t('about') }} <ArrowRight :size="18" /></button>
            </div>
        </section>
        <ProductShelf :products="camp" camping @view="open" />
    </StoreLayout>
</template>
