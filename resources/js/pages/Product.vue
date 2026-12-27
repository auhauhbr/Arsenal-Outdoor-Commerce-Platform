<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { ChevronRight } from '@lucide/vue'
import { onMounted, onUnmounted, ref, useTemplateRef, watch } from 'vue'
import ProductCard from '../components/ProductCard.vue'
import ProductGallery from '../components/ProductGallery.vue'
import StoreLayout from '../components/StoreLayout.vue'
import { catalogReturn, useStore, type Product } from '../gear'
import { useStoreText } from '../i18n'

type Specification = { name: string, value: string | boolean, type: string, unit: string | null }
type Details = Product & {
    sku: string
    category: { slug: string, name: string }
    gallery: { path: string, alt: string }[]
    specifications: Specification[]
}

const props = defineProps<{ product: Details, related: Product[] }>()
const page = useStore()
const { t, price } = useStoreText()
const description = useTemplateRef('description')
const expanded = ref(false)
const overflowing = ref(false)

function measure() {
    const text = description.value
    if (text) overflowing.value = text.scrollHeight > parseFloat(getComputedStyle(text).lineHeight) * 4 + 1
}
const observer = new ResizeObserver(measure)
onMounted(() => observer.observe(description.value!))
onUnmounted(() => observer.disconnect())
watch(() => props.product.description, () => {
    expanded.value = false
    measure()
}, { flush: 'post' })

function format(spec: Specification) {
    if (typeof spec.value === 'boolean') return t(spec.value ? 'yes' : 'no')
    if (spec.type === 'number') {
        return new Intl.NumberFormat(page.props.locale, { maximumFractionDigits: 4 }).format(Number(spec.value))
    }
    return spec.value
}
</script>

<template>
    <Head :title="product.name + ' | Arsenal'" />
    <StoreLayout v-slot="{ open }">
        <div class="wrap detail">
            <nav class="crumbs" :aria-label="t('catalog')">
                <Link :href="'/' + page.props.locale.toLowerCase()">{{ t('home') }}</Link><ChevronRight :size="14" />
                <Link :href="'/' + page.props.locale.toLowerCase() + (catalogReturn(page.url) || '/catalog')">{{ t('catalog') }}</Link>
                <ChevronRight :size="14" />
                <Link :href="'/' + page.props.locale.toLowerCase() + '/catalog/' + product.category.slug">{{ product.category.name }}</Link>
                <ChevronRight :size="14" /><span aria-current="page">{{ product.name }}</span>
            </nav>
            <div class="detail-top">
                <ProductGallery :key="product.id" :images="product.gallery" />
                <div class="summary">
                    <span class="brand">{{ product.brand }}</span>
                    <h1>{{ product.name }}</h1>
                    <p>{{ t('sku') }} {{ product.sku }}</p>
                    <div v-if="product.amount !== null && product.cents !== null" class="price">
                        <strong>{{ price(product.amount) }}</strong>
                        <del v-if="product.saving"><span class="sr-only">{{ t('original') }}</span>{{ price(product.cents) }}</del>
                        <span v-if="product.saving" class="discount">−{{ product.saving }}%</span>
                    </div>
                    <p>{{ t('demo') }}</p>
                </div>
            </div>
            <section v-show="product.description">
                <h2>{{ t('description') }}</h2>
                <p id="description" ref="description" :class="{ collapsed: !expanded }">{{ product.description }}</p>
                <button v-if="overflowing" :aria-expanded="expanded" aria-controls="description" @click="expanded = !expanded">
                    {{ t(expanded ? 'less' : 'more') }}
                </button>
            </section>
            <section v-if="product.specifications.length">
                <h2 id="specs">{{ t('specifications') }}</h2>
                <table aria-labelledby="specs">
                    <tbody>
                        <tr v-for="(spec, i) in product.specifications" :key="i">
                            <th scope="row">{{ spec.name }}</th>
                            <td>{{ format(spec) }} {{ spec.unit }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>
            <section v-if="related.length">
                <h2>{{ t('related') }}</h2>
                <div class="related">
                    <ProductCard v-for="item in related" :key="item.id" :item="item" @view="open" />
                </div>
            </section>
        </div>
    </StoreLayout>
</template>
