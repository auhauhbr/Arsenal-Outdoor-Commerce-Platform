<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { ChevronLeft, ChevronRight, Search } from '@lucide/vue'
import { computed, onMounted, ref, useTemplateRef } from 'vue'
import { issues, qualities, statuses, useAdmin, type Diagnosis, type Groups, type Health, type Selection } from '../../admin'
import AdminLayout from '../../components/AdminLayout.vue'
import HealthSummary from '../../components/admin/HealthSummary.vue'
import ProductTable from '../../components/admin/ProductTable.vue'
import { languages, useStoreText } from '../../i18n'

const props = defineProps<Groups & {
    health: Health, selection: Selection,
    products: { items: Diagnosis[], current: number, total: number, last: number },
}>()
const { t } = useStoreText()
const { healthUrl, number } = useAdmin()
const page = usePage()
const filters = ref<Selection>({ ...props.selection })
const directories = computed(() => [
    { title: t('emptyCategories'), rows: props.categories.filter(group => group.active && !group.total) },
    { title: t('emptyBrands'), rows: props.brands.filter(group => group.active && !group.total) },
])

const results = useTemplateRef('results')
onMounted(() => {
    if (props.selection.product || props.selection.page) results.value?.focus()
})

function apply() {
    router.get(healthUrl({ ...filters.value, page: undefined, product: undefined }), {}, {
        preserveState: true,
        onSuccess: () => results.value?.focus(),
    })
}

function pageUrl(value: number) {
    return healthUrl({ ...props.selection, page: value === 1 ? undefined : String(value) })
}
</script>

<template>
    <Head :title="t('catalogHealth') + ' — Arsenal'" />
    <AdminLayout>
        <div class="report">
            <h1>{{ t('catalogHealth') }}</h1>
            <section class="sheet" :aria-label="t('allCatalog')">
                <p class="scope">{{ t('allCatalog') }}</p>
                <HealthSummary :health="health" compact />
            </section>
            <section class="sheet">
                <h2>{{ t('filters') }}</h2>
                <p v-if="page.props.errors.filters" role="alert" class="blocked">{{ page.props.errors.filters }}</p>
                <form :action="healthUrl()" @submit.prevent="apply">
                    <label>{{ t('nameOrSku') }}
                        <input v-model.trim="filters.q" type="search" name="q" maxlength="100">
                    </label>
                    <label>{{ t('quality') }}
                        <select v-model="filters.quality" name="quality">
                            <option :value="undefined">{{ t('all') }}</option>
                            <option v-for="quality in qualities" :key="quality" :value="quality">{{ t(quality) }}</option>
                        </select>
                    </label>
                    <label>{{ t('issue') }}
                        <select v-model="filters.issue" name="issue">
                            <option :value="undefined">{{ t('all') }}</option>
                            <option v-for="issue in issues" :key="issue" :value="issue">
                                {{ t(issue === 'translation' || issue === 'hidden' ? issue : `issue_${issue}`) }}
                            </option>
                        </select>
                    </label>
                    <label>{{ t('missingLanguage') }}
                        <select v-model="filters.translation" name="translation">
                            <option :value="undefined">{{ t('all') }}</option>
                            <option v-for="(name, code) in languages" :key="code" :value="code" :lang="code">{{ name }}</option>
                        </select>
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
                    <div class="filter-actions">
                        <button class="primary"><Search :size="16" />{{ t('apply') }}</button>
                        <Link :href="healthUrl()">{{ t('clear') }}</Link>
                    </div>
                </form>
                <div ref="results" class="result-count" role="status" tabindex="-1">
                    {{ t('results') }} · {{ number.format(products.total) }}
                    <span v-if="selection.product">{{ t('product') }} #{{ selection.product }}</span>
                </div>
                <ProductTable v-if="products.items.length" :key="page.url" :items="products.items" diagnostic :selected="selection.product" />
                <p v-else class="message">{{ t('noMatches') }}</p>
                <nav v-if="products.last > 1" :aria-label="t('pages')">
                    <Link v-if="products.current > 1" class="icon" :href="pageUrl(products.current - 1)" :aria-label="t('previousPage')">
                        <ChevronLeft :size="18" />
                    </Link>
                    {{ t('page') }} {{ number.format(products.current) }} / {{ number.format(products.last) }}
                    <Link v-if="products.current < products.last" class="icon" :href="pageUrl(products.current + 1)" :aria-label="t('nextPage')">
                        <ChevronRight :size="18" />
                    </Link>
                </nav>
            </section>
            <div class="pair">
                <section v-for="group in directories" :key="group.title" class="sheet">
                    <h2>{{ group.title }} · {{ number.format(group.rows.length) }}</h2>
                    <ul v-if="group.rows.length" tabindex="0" :aria-label="group.title">
                        <li v-for="row in group.rows" :key="row.id">{{ row.name }}</li>
                    </ul>
                    <p v-else class="message">{{ t('none') }}</p>
                </section>
            </div>
        </div>
    </AdminLayout>
</template>

<style scoped>
.scope, .result-count, [role=alert] { padding: 10px 16px; border-bottom: var(--line); font-size: 14px; }
.scope { color: var(--secondary); }
form { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; padding: 16px; }
label { font-size: 13px; font-weight: bold; color: var(--secondary); }
input, select { display: block; width: 100%; height: 40px; background: var(--background); color: var(--text); border: var(--line); font: 14px var(--body); margin-top: 6px; padding: 0 10px; }
.filter-actions { display: flex; align-items: center; gap: 10px; align-self: end; font-size: 13px; }
.primary { flex: 1; padding: 8px; font-size: 15px; height: 40px; gap: 8px; margin: 0; }
.filter-actions a { display: flex; align-items: center; min-height: 40px; padding-inline: 4px; }
.filter-actions a:hover { color: var(--action); }
.result-count { display: flex; gap: 16px; border-top: var(--line); font-weight: bold; }
.result-count span { color: var(--action); }
nav { display: flex; align-items: center; justify-content: center; gap: 16px; font-size: 14px; padding: 10px; }
.icon { border: var(--line); }
ul { overflow-y: auto; max-height: 230px; }
li { padding: 9px 16px; font-size: 14px; overflow-wrap: anywhere; }
li + li { border-top: var(--line); }
@media (max-width: 1199px) {
    form { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 600px) {
    form { padding: 12px; gap: 10px; }
    input, select { font-size: 16px; }
    label:first-child, label:nth-child(4), label:last-of-type, .filter-actions { grid-column: span 2; }
    .filter-actions { justify-content: space-between; }
}
</style>
