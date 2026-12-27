<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ChevronLeft, ChevronRight, SlidersHorizontal, X } from '@lucide/vue'
import { computed, onUnmounted, ref, useTemplateRef } from 'vue'
import { sorts, type Catalog, type Selection } from '../catalog'
import CatalogFilters from '../components/CatalogFilters.vue'
import CategoryStrip from '../components/CategoryStrip.vue'
import ProductCard from '../components/ProductCard.vue'
import StoreLayout from '../components/StoreLayout.vue'
import { useStore } from '../gear'
import { useStoreText } from '../i18n'

const props = defineProps<Catalog>()
const page = useStore()
const { t, price } = useStoreText()
const home = computed(() => '/' + page.props.locale.toLowerCase())
const base = computed(() => home.value + '/catalog')
const categories = computed(() => props.selection.filters?.category ?? [])
const category = computed(() => categories.value.length === 1
    ? page.props.departments.find(item => item.slug === categories.value[0]) : undefined)
const title = computed(() => category.value?.name ?? (props.selection.sale ? t('sale') : t('catalog')))
const drawer = useTemplateRef('drawer')
const body = useTemplateRef('body')
const breakpoint = window.matchMedia('(max-width: 979px)')
const mobile = ref(breakpoint.matches)
function resize() {
    mobile.value = breakpoint.matches
    if (!mobile.value) drawer.value?.close()
}
breakpoint.addEventListener('change', resize)
onUnmounted(() => breakpoint.removeEventListener('change', resize))

const translatedGroups = computed(() => props.groups.map(group => ({
    ...group,
    options: group.options.map(option => ({
        ...option,
        label: group.type === 'boolean' ? t(option.value === 'true' ? 'yes' : 'no')
            : group.type === 'number' ? new Intl.NumberFormat(page.props.locale, { maximumFractionDigits: 4 }).format(Number(option.value)) + ' ' + (group.unit ?? '')
            : option.label,
    })),
})))

function change(patch: Selection) {
    const next = { ...props.selection, page: undefined, ...patch }
    const filters = { ...next.filters }
    const single = filters.category?.length === 1 ? filters.category[0] : null
    if (single) delete filters.category
    const url = base.value + (single ? '/' + single : '')
    router.get(url, { ...next, filters }, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            if (body.value && (patch.page || (!drawer.value?.open && body.value.getBoundingClientRect().top < 0))) {
                body.value.scrollIntoView()
            }
        },
    })
}

function toggle(key: string, value: string) {
    const filters = { ...props.selection.filters }
    const options = new Set(filters[key])
    if (options.has(value)) options.delete(value)
    else options.add(value)
    if (options.size) filters[key] = [...options]
    else delete filters[key]
    change({ filters })
}

const chips = computed(() => {
    const { q, min, max, sale, filters } = props.selection
    const list = translatedGroups.value.flatMap(group => group.options
        .filter(option => filters?.[group.key]?.includes(option.value))
        .map(option => ({
            label: (group.name ? group.name + ' · ' : '') + option.label,
            remove: () => toggle(group.key, option.value),
        })))
    if (q) list.push({ label: q, remove: () => change({ q: undefined }) })
    if (sale) list.push({ label: t('sale'), remove: () => change({ sale: undefined }) })
    if (min) list.push({ label: '≥ ' + price(Number(min)), remove: () => change({ min: undefined }) })
    if (max) list.push({ label: '≤ ' + price(Number(max)), remove: () => change({ max: undefined }) })
    return list
})

function clear() {
    change({ filters: {}, q: undefined, sale: undefined, min: undefined, max: undefined })
}

const pages = computed(() => {
    const { current, last } = props.products
    const start = Math.max(1, Math.min(current - 2, last - 4))
    return Array.from({ length: Math.min(5, last) }, (_, index) => start + index)
})
</script>

<template>
    <Head :title="title + ' | Arsenal'" />
    <StoreLayout v-slot="{ open }">
        <div class="catalog">
            <div class="wrap">
                <nav class="crumbs" :aria-label="t('catalog')">
                    <Link :href="home">{{ t('home') }}</Link><ChevronRight :size="14" />
                    <Link :href="base">{{ t('catalog') }}</Link>
                    <template v-if="category || selection.sale">
                        <ChevronRight :size="14" /><span>{{ title }}</span>
                    </template>
                </nav>
                <h1>{{ title }}</h1>
                <p v-if="category" class="category-description">{{ category.description }}</p>
            </div>
            <CategoryStrip :selected="categories" @select="item => change({ filters: { ...selection.filters, category: [item.slug] } })" />
            <div ref="body" class="wrap catalog-body">
                <aside v-if="!mobile" class="facets">
                    <h2>{{ t('filters') }}</h2>
                    <CatalogFilters :groups="translatedGroups" :selection="selection" @toggle="toggle" @change="change" />
                </aside>
                <dialog v-else ref="drawer" aria-labelledby="filter-heading" class="drawer">
                    <div class="dialog-header flex items-center justify-between">
                        <h2 id="filter-heading">{{ t('filters') }}</h2>
                        <button class="icon" :aria-label="t('close')" @click="drawer?.close()"><X /></button>
                    </div>
                    <CatalogFilters :groups="translatedGroups" :selection="selection" @toggle="toggle" @change="change" />
                    <div class="drawer-bottom">
                        <button @click="clear">{{ t('clear') }}</button>
                        <button class="primary" @click="drawer?.close()">{{ t('showResults') }} ({{ products.total }})</button>
                    </div>
                </dialog>
                <section class="catalog-list" :aria-label="t('results')">
                    <div class="catalog-tools">
                        <strong role="status">{{ t('results') }} ({{ products.total }})</strong>
                        <button v-if="mobile" class="filter-toggle" @click="drawer?.showModal()">
                            <SlidersHorizontal :size="17" />{{ t('filters') }}
                        </button>
                        <label>{{ t('sort') }}
                            <select :value="selection.sort ?? 'featured'" @change="change({ sort: ($event.target as HTMLSelectElement).value as Selection['sort'] })">
                                <option v-for="sort in sorts" :key="sort" :value="sort">{{ t(sort) }}</option>
                            </select>
                        </label>
                        <label>{{ t('perPage') }}
                            <select :value="selection.perPage ?? '12'" @change="change({ perPage: ($event.target as HTMLSelectElement).value })">
                                <option v-for="n in [12, 24, 36]" :key="n">{{ n }}</option>
                            </select>
                        </label>
                    </div>
                    <div v-if="chips.length" class="chips" role="group" :aria-label="t('activeFilters')">
                        <button v-for="(chip, index) in chips" :key="index" @click="chip.remove">
                            {{ chip.label }}<X :size="16" />
                        </button>
                        <button @click="clear">{{ t('clear') }}</button>
                    </div>
                    <div v-if="products.items.length" class="catalog-grid">
                        <ProductCard v-for="item in products.items" :key="item.id" :item="item" @view="open" />
                    </div>
                    <div v-else class="empty">
                        <p>{{ t('noResults') }}</p>
                        <button class="primary" @click="clear">{{ t('clear') }}</button>
                    </div>
                    <nav class="pagination" :aria-label="t('pages')">
                        <button :disabled="products.current <= 1" :aria-label="t('previousPage')" @click="change({ page: String(products.current - 1) })"><ChevronLeft :size="18" /></button>
                        <button v-for="n in pages" :key="n" :aria-current="n === products.current ? 'page' : undefined" @click="change({ page: String(n) })">{{ n }}</button>
                        <button :disabled="products.current >= products.last" :aria-label="t('nextPage')" @click="change({ page: String(products.current + 1) })"><ChevronRight :size="18" /></button>
                    </nav>
                </section>
            </div>
        </div>
    </StoreLayout>
</template>
