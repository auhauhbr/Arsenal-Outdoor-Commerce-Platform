<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { Archive, ArrowRight, CircleCheck, FilePenLine, Package } from '@lucide/vue'
import { useAdmin, type Groups, type Health, type Overview, type ProductRow } from '../../admin'
import AdminLayout from '../../components/AdminLayout.vue'
import Distribution from '../../components/admin/Distribution.vue'
import HealthSummary from '../../components/admin/HealthSummary.vue'
import ProductTable from '../../components/admin/ProductTable.vue'
import { useStoreText } from '../../i18n'

defineProps<Groups & { overview: Overview, health: Health, recent: ProductRow[] }>()
const { t } = useStoreText()
const { number, healthUrl } = useAdmin()
const icons = { total: Package, published: CircleCheck, draft: FilePenLine, archived: Archive }
</script>

<template>
    <Head :title="t('dashboard') + ' — Arsenal'" />
    <AdminLayout>
        <div class="report">
            <h1>{{ t('dashboard') }}</h1>
            <section class="overview sheet" :aria-label="t('catalogOverview')">
                <Link v-for="(icon, key) in icons" :key="key" :class="key" :href="healthUrl(key === 'total' ? {} : { status: key })">
                    <component :is="icon" :size="20" aria-hidden="true" />
                    <span>{{ t(key) }}</span><strong>{{ number.format(overview[key]) }}</strong>
                </Link>
            </section>
            <section class="sheet">
                <h2><Link :href="healthUrl()">{{ t('catalogHealth') }}<ArrowRight :size="20" /></Link></h2>
                <HealthSummary :health="health" />
            </section>
            <div class="pair">
                <Distribution :groups="categories" :title="t('byCategory')" />
                <Distribution :groups="brands" :title="t('byBrand')" />
            </div>
            <section class="sheet">
                <h2>{{ t('recentProducts') }}</h2>
                <ProductTable v-if="recent.length" :items="recent" />
                <p v-else class="message">{{ t('noProducts') }}</p>
            </section>
        </div>
    </AdminLayout>
</template>

<style scoped>
.overview { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); background: var(--border); gap: 1px; }
.overview a { display: grid; grid-template-columns: 1fr auto; align-items: center; gap: 8px; padding: 16px 18px; border-top: 2px solid currentColor; background: var(--surface); }
.overview a.total { color: var(--action); }
.overview svg { grid-column: 2; grid-row: 1; }
.overview span { color: var(--text); font-weight: bold; font-size: 14px; }
.overview strong { grid-column: span 2; font: 600 34px/1.15 var(--display); }
.overview a:hover { background: var(--hover); }
@media (max-width: 1000px) {
    .overview { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .overview a { padding: 12px; }
    .overview span { font-size: 13px; }
}
</style>
