<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { Eye, Pencil, Plus, Search, Trash2 } from '@lucide/vue'
import { ref, useTemplateRef } from 'vue'
import AdminLayout from '../../components/AdminLayout.vue'
import ImpactDialog from '../../components/admin/ImpactDialog.vue'
import Pagination from '../../components/admin/Pagination.vue'
import { kinds, type Attribute } from '../../attributes'
import { useDirectory, type Filters } from '../../directory'
import { useStoreText } from '../../i18n'

type Row = Attribute & { label: string, options_count: number, categories_count: number }
const props = defineProps<{
    selection: Filters, manage: boolean, notice?: string, categories: { id: number, label: string }[],
    entries: { items: Row[], current: number, last: number, total: number },
}>()
const { base, url } = useDirectory()
const { t } = useStoreText()
const page = usePage()
const dialog = useTemplateRef('dialog')
const filters = ref({ q: '', kind: '', category: '', linked: '', used: '', sort: 'name', direction: 'asc', ...props.selection })
const columns = ['name', 'slug', 'kind', 'unit', 'options', 'categories', 'products', 'actions'] as const
</script>

<template>
    <Head :title="t('attributeList') + ' — Arsenal'" />
    <AdminLayout>
        <div class="report directory">
            <div class="directory-head">
                <h1>{{ t('attributeList') }}</h1>
                <Link v-if="manage" class="primary" :href="url('/create')"><Plus :size="18" />{{ t('newAttribute') }}</Link>
            </div>
            <p v-if="notice" role="status" class="feedback ready">{{ notice }}</p>
            <p v-if="page.props.errors.filters" role="alert" class="feedback blocked">{{ page.props.errors.filters }}</p>
            <section class="sheet">
                <form class="padded search-grid" @submit.prevent="router.get(url('', { ...filters, page: undefined }))">
                    <label>{{ t('searchDirectory') }}<input v-model.trim="filters.q" name="q" type="search" maxlength="100"></label>
                    <label>{{ t('kind') }}<select v-model="filters.kind" name="kind">
                        <option value="">{{ t('all') }}</option>
                        <option v-for="kind in kinds" :key="kind" :value="kind">{{ t(kind) }}</option>
                    </select></label>
                    <label>{{ t('category') }}<select v-model="filters.category" name="category">
                        <option value="">{{ t('all') }}</option>
                        <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.label }}</option>
                    </select></label>
                    <label v-for="key in (['linked','used'] as const)" :key="key">{{ t(key) }}
                        <select v-model="filters[key]" :name="key">
                            <option value="">{{ t('all') }}</option><option value="1">{{ t('yes') }}</option><option value="0">{{ t('no') }}</option>
                        </select>
                    </label>
                    <label>{{ t('sort') }}<select v-model="filters.sort">
                        <option v-for="key in (['name','slug','kind','options','categories','products'] as const)" :key="key" :value="key === 'kind' ? 'type' : key">{{ t(key) }}</option>
                    </select></label>
                    <label>{{ t('direction') }}<select v-model="filters.direction">
                        <option value="asc">{{ t('ascending') }}</option><option value="desc">{{ t('descending') }}</option>
                    </select></label>
                    <div class="actions-row">
                        <button class="primary"><Search :size="16" />{{ t('apply') }}</button>
                        <Link :href="base">{{ t('clear') }}</Link>
                        <strong>{{ t('results') }} · {{ entries.total }}</strong>
                    </div>
                </form>
                <div v-if="entries.total" class="table-scroll" tabindex="0" role="region" :aria-label="t('attributeList')">
                    <table>
                        <thead><tr><th v-for="key in columns" :key="key">{{ t(key) }}</th></tr></thead>
                        <tbody><tr v-for="item in entries.items" :key="item.id">
                            <th scope="row" class="names"><Link :href="url('/' + item.id)">{{ item.label }}</Link></th>
                            <td>{{ item.slug }}</td><td>{{ t(item.type) }}</td><td>{{ item.unit || '—' }}</td>
                            <td>{{ item.type === 'select' ? item.options_count : '—' }}</td><td>{{ item.categories_count }}</td><td>{{ item.values_count }}</td>
                            <td><div class="record-actions">
                                <Link class="icon" :href="url('/' + item.id)" :aria-label="t('viewEntry') + ' · ' + item.label"><Eye :size="17" /></Link>
                                <Link class="icon" :href="url('/' + item.id + '/edit')" :aria-label="t('edit') + ' · ' + item.label"><Pencil :size="16" /></Link>
                                <button v-if="manage" class="icon blocked" :aria-label="t('delete') + ' · ' + item.label"
                                    @click="dialog?.openAttribute(item.id, item.label, { operation: 'deleteAttribute' }, url().slice(base.length))"><Trash2 :size="16" /></button>
                            </div></td>
                        </tr></tbody>
                    </table>
                </div>
                <p v-else class="message">{{ t('emptyDirectory') }}</p>
                <Pagination :current="entries.current" :last="entries.last" :page-url="n => url('', { page: String(n) })" />
            </section>
            <ImpactDialog ref="dialog" />
        </div>
    </AdminLayout>
</template>

<style scoped>
.search-grid { display: grid; gap: 14px; grid-template-columns: repeat(5, minmax(0, 1fr)); align-items: end; }
.actions-row { grid-column: span 3; }
.actions-row strong { margin-left: auto; }
@media(max-width:1150px) {
    .search-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .actions-row { grid-column: 1/-1; }
}
</style>
