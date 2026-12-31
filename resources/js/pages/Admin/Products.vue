<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { Plus, Search } from '@lucide/vue'
import { onMounted, ref, useTemplateRef } from 'vue'
import { statuses, useAdmin, type Groups, type ListedProduct, type ProductFilters } from '../../admin'
import AdminLayout from '../../components/AdminLayout.vue'
import Pagination from '../../components/admin/Pagination.vue'
import ProductTable from '../../components/admin/ProductTable.vue'
import { useStoreText } from '../../i18n'

const props = defineProps<Groups & {
    selection: ProductFilters, notice?: string,
    products: { items: ListedProduct[], current: number, total: number, last: number },
}>()
const { t } = useStoreText()
const { productsUrl, number } = useAdmin()
const page = usePage()
const orders = ['updated-desc', 'updated-asc', 'name-asc', 'name-desc', 'price-asc', 'price-desc'] as const
const filters = ref({ sort: 'updated-desc', perPage: '12', ...props.selection })
const bounds = { min: 'minimum', max: 'maximum' } as const
const dollars = ref({
    min: props.selection.min ? Number(props.selection.min) / 100 : '',
    max: props.selection.max ? Number(props.selection.max) / 100 : '',
})
const results = useTemplateRef('results')
onMounted(() => {
    if (props.selection.page) results.value?.focus()
})

function cents(value: number | string) {
    return value === '' ? undefined : String(Math.round(Number(value) * 100))
}

function apply() {
    router.get(productsUrl({
        ...filters.value, min: cents(dollars.value.min), max: cents(dollars.value.max), page: undefined,
    }), {}, { preserveState: true, onSuccess: () => results.value?.focus() })
}

function pageUrl(value: number) {
    return productsUrl({ ...props.selection, page: value === 1 ? undefined : String(value) })
}
</script>

<template>
    <Head :title="t('products') + ' — Arsenal'" />
    <AdminLayout>
        <div class="report directory">
            <div class="directory-head">
                <h1>{{ t('products') }}</h1>
                <Link class="primary" :href="productsUrl(selection, '/create')"><Plus :size="18" />{{ t('newProduct') }}</Link>
            </div>
            <p v-if="notice" class="feedback ready" role="status">{{ notice }}</p>
            <section class="sheet">
                <h2>{{ t('filters') }}</h2>
                <p v-if="page.props.errors.filters" role="alert" class="feedback blocked">{{ page.props.errors.filters }}</p>
                <form class="padded" @submit.prevent="apply">
                    <label>{{ t('nameOrSku') }}
                        <input v-model.trim="filters.q" type="search" name="q" maxlength="100">
                    </label>
                    <label>{{ t('category') }}
                        <select v-model="filters.category" name="category">
                            <option :value="undefined">{{ t('all') }}</option>
                            <option v-for="category in categories" :key="category.id" :value="String(category.id)">{{ category.name }}</option>
                        </select>
                    </label>
                    <label>{{ t('brand') }}
                        <select v-model="filters.brand" name="brand">
                            <option :value="undefined">{{ t('all') }}</option>
                            <option v-for="brand in brands" :key="brand.id" :value="String(brand.id)">{{ brand.name }}</option>
                        </select>
                    </label>
                    <label>{{ t('status') }}
                        <select v-model="filters.status" name="status">
                            <option :value="undefined">{{ t('all') }}</option>
                            <option v-for="status in statuses" :key="status" :value="status">{{ t(status) }}</option>
                        </select>
                    </label>
                    <label v-for="(label, key) in bounds" :key="key">{{ t(label) }} (USD)
                        <input v-model="dollars[key]" type="number" :name="key" step="0.01" max="21474836.47"
                            :min="key === 'max' && dollars.min !== '' ? dollars.min : 0">
                    </label>
                    <label>{{ t('sort') }}
                        <select v-model="filters.sort" name="sort">
                            <option v-for="order in orders" :key="order" :value="order">{{ t(order) }}</option>
                        </select>
                    </label>
                    <label>{{ t('perPage') }}
                        <select v-model="filters.perPage" name="perPage">
                            <option v-for="size in [12, 24, 48]" :key="size" :value="String(size)">{{ size }}</option>
                        </select>
                    </label>
                    <div class="line">
                        <label class="check">
                            <input v-model="filters.sale" type="checkbox" name="sale" true-value="1" false-value="">
                            {{ t('discounted') }}
                        </label>
                        <button class="primary"><Search :size="16" />{{ t('apply') }}</button>
                        <Link :href="productsUrl()">{{ t('clear') }}</Link>
                    </div>
                </form>
                <div ref="results" class="results" role="status" tabindex="-1">{{ t('results') }} · {{ number.format(products.total) }}</div>
                <ProductTable v-if="products.items.length" :items="products.items" :selection="selection" listing />
                <p v-else class="message">{{ t('noMatches') }}</p>
                <Pagination :current="products.current" :last="products.last" :page-url="pageUrl" />
            </section>
        </div>
    </AdminLayout>
</template>

<style scoped>
form { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
.line { grid-column: 1 / -1; align-items: center; }
.line a { padding-block: 12px; }
.results { padding: 10px 16px; font-weight: bold; border-block: var(--line); }
@media (max-width: 1199px) {
    form { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 600px) {
    form { gap: 10px; }
    form > label:first-child, form > label:has([name=sort]) { grid-column: span 2; }
    form > label:has([name=perPage]) { grid-area: 3 / 2; }
    .line .check { width: 100%; }
}
</style>
