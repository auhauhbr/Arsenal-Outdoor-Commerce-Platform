<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { ChevronDown, ChevronRight, Eye, ListTree, Pencil, Plus, Power, Search, Table2, Trash2 } from '@lucide/vue'
import { computed, ref, useTemplateRef } from 'vue'
import { useAdmin } from '../../admin'
import { useDirectory, type Directory, type Entry, type Filters } from '../../directory'
import { useStoreText } from '../../i18n'
import AdminLayout from '../../components/AdminLayout.vue'
import ImpactDialog from '../../components/admin/ImpactDialog.vue'
import Pagination from '../../components/admin/Pagination.vue'

const props = defineProps<{
    directory: Directory, selection: Filters, canDelete: boolean, canChangeStatus: boolean,
    notice?: string, entries: { items: Entry[], current: number, last: number, total: number },
}>()
const page = usePage()
const { t } = useStoreText()
const { date } = useAdmin()
const { category, url } = useDirectory()
const dialog = useTemplateRef('dialog')
const tree = computed(() => props.selection.view === 'tree')
const filters = ref({ q: '', state: '', sort: category.value ? 'position' : 'name', direction: 'asc', ...props.selection })
const collapsed = ref(new Set<number>())
const branches = computed(() => {
    const groups = new Map<number, Entry[]>()
    for (const item of props.entries.items) {
        const parent = item.parent_id ?? 0
        if (!groups.has(parent)) groups.set(parent, [])
        groups.get(parent)!.push(item)
    }
    return groups
})
const rows = computed(() => {
    if (!tree.value) return props.entries.items.map(item => ({ item, level: 0 }))
    const result: { item: Entry, level: number }[] = []
    const stack = (branches.value.get(0) ?? []).map(item => ({ item, level: 0 })).reverse()
    while (stack.length) {
        const row = stack.pop()!
        result.push(row)
        if (!collapsed.value.has(row.item.id)) {
            const children = branches.value.get(row.item.id) ?? []
            for (let i = children.length - 1; i >= 0; i--) stack.push({ item: children[i], level: row.level + 1 })
        }
    }
    return result
})
function toggle(id: number) {
    if (collapsed.value.has(id)) collapsed.value.delete(id)
    else collapsed.value.add(id)
}
function apply() {
    router.get(url('', { ...filters.value, page: undefined }))
}
</script>

<template>
    <Head :title="t(directory) + ' — Arsenal'" />
    <AdminLayout>
        <div class="report directory">
            <div class="directory-head">
                <h1>{{ t(directory) }}</h1>
                <Link class="primary" :href="url('/create')"><Plus :size="18" />{{ t(category ? 'newCategory' : 'newBrand') }}</Link>
            </div>
            <p v-if="notice" class="feedback ready" role="status">{{ notice }}</p>
            <p v-if="page.props.errors.filters" class="feedback blocked" role="alert">{{ page.props.errors.filters }}</p>
            <section class="sheet">
                <form class="directory-filters" @submit.prevent="apply">
                    <label>{{ t('searchDirectory') }}<input v-model.trim="filters.q" name="q" type="search" maxlength="100"></label>
                    <label>{{ t('state') }}
                        <select v-model="filters.state" name="state">
                            <option value="">{{ t('all') }}</option>
                            <option value="active">{{ t('active') }}</option>
                            <option value="inactive">{{ t('inactive') }}</option>
                            <option v-if="category" value="inherited">{{ t('inherited') }}</option>
                        </select>
                    </label>
                    <template v-if="!tree">
                        <label>{{ t('sort') }}
                            <select v-model="filters.sort" name="sort">
                                <option value="name">{{ t('name') }}</option><option value="slug">{{ t('slug') }}</option>
                                <option v-if="category" value="position">{{ t('position') }}</option>
                                <option value="products">{{ t('products') }}</option>
                                <option v-if="!category" value="visible">{{ t('visibleCount') }}</option>
                                <option value="updated">{{ t('updated') }}</option>
                            </select>
                        </label>
                        <label>{{ t('direction') }}
                            <select v-model="filters.direction" name="direction">
                                <option value="asc">{{ t('ascending') }}</option><option value="desc">{{ t('descending') }}</option>
                            </select>
                        </label>
                    </template>
                    <div class="actions-row">
                        <button class="primary"><Search :size="16" />{{ t('apply') }}</button>
                        <Link :href="url('', { q: '', state: '', sort: '', direction: '', page: '' })">{{ t('clear') }}</Link>
                    </div>
                </form>
                <div class="bar">
                    <strong>{{ t('results') }} · {{ entries.total }}</strong>
                    <div v-if="category" class="modes">
                        <Link :href="url('', { view: undefined, page: undefined })" :aria-current="!tree ? 'page' : undefined"><Table2 :size="16" />{{ t('table') }}</Link>
                        <Link :href="url('', { view: 'tree', page: undefined })" :aria-current="tree ? 'page' : undefined"><ListTree :size="16" />{{ t('tree') }}</Link>
                    </div>
                    <button v-if="tree && branches.size > 1" @click="collapsed = collapsed.size ? new Set() : new Set(branches.keys())">
                        {{ t(collapsed.size ? 'expandAll' : 'collapseAll') }}
                    </button>
                </div>
                <p v-if="tree && (selection.state || selection.q)" class="message">{{ t('ancestorsIncluded') }}</p>
                <div v-if="entries.total" class="table-scroll" tabindex="0" role="region" :aria-label="t(directory)">
                    <table>
                        <thead><tr>
                            <th>{{ t('name') }}</th>
                            <template v-if="!tree">
                                <th>{{ t('slug') }}</th>
                                <th v-if="category">{{ t('parent') }}</th>
                                <th v-if="category">{{ t('position') }}</th>
                            </template>
                            <th>{{ t('products') }}</th>
                            <th v-if="!category">{{ t('visibleCount') }}</th>
                            <th>{{ t('state') }}</th>
                            <th>{{ t(category ? 'effective' : 'updated') }}</th>
                            <th>{{ t('actions') }}</th>
                        </tr></thead>
                        <tbody>
                            <tr v-for="{item, level} in rows" :key="item.id">
                                <th scope="row">
                                    <div class="record-name" :style="{ paddingLeft: level * 22 + 'px' }">
                                        <button v-if="tree && branches.has(item.id)" class="icon" :aria-expanded="!collapsed.has(item.id)"
                                            :aria-label="t(collapsed.has(item.id) ? 'expand' : 'collapse') + ' · ' + item.label" @click="toggle(item.id)">
                                            <ChevronRight v-if="collapsed.has(item.id)" :size="17" /><ChevronDown v-else :size="17" />
                                        </button>
                                        <span v-else-if="tree" class="leaf" />
                                        <img v-if="category" :src="item.image" width="36" height="36" alt="" loading="lazy">
                                        <Link :href="url('/' + item.id)">{{ item.label }}</Link>
                                    </div>
                                </th>
                                <template v-if="!tree">
                                    <td>{{ item.slug }}</td>
                                    <td v-if="category">{{ item.parent_name || '—' }}</td>
                                    <td v-if="category">{{ item.position }}</td>
                                </template>
                                <td>{{ item.products_count }}</td>
                                <td v-if="!category">{{ item.visible_count }}</td>
                                <td :class="item.active ? 'ready' : 'archived'">{{ t(item.active ? 'active' : 'inactive') }}</td>
                                <td v-if="category" :class="{ attention: item.active && !item.effective }">
                                    {{ t(item.effective ? 'active' : item.active ? 'inherited' : 'inactive') }}
                                </td>
                                <td v-else>{{ item.updated_at ? date.format(new Date(item.updated_at)) : '—' }}</td>
                                <td>
                                    <div class="record-actions">
                                        <Link class="icon" :href="url('/' + item.id)" :title="t('viewEntry')" :aria-label="t('viewEntry') + ' · ' + item.label"><Eye :size="17" /></Link>
                                        <Link class="icon" :href="url('/' + item.id + '/edit')" :title="t('edit')" :aria-label="t('edit') + ' · ' + item.label"><Pencil :size="16" /></Link>
                                        <button v-if="canChangeStatus" class="icon" :title="t(item.active ? 'deactivate' : 'activate')"
                                            :aria-label="t(item.active ? 'deactivate' : 'activate') + ' · ' + item.label"
                                            @click="dialog?.open(item, item.active ? 'deactivate' : 'activate')"><Power :size="17" /></button>
                                        <button v-if="canDelete" class="icon blocked" :title="t('delete')" :aria-label="t('delete') + ' · ' + item.label"
                                            @click="dialog?.open(item, 'delete')"><Trash2 :size="16" /></button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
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
.directory-filters { display: flex; align-items: flex-end; flex-wrap: wrap; gap: 12px; padding: 16px; }
.directory-filters label { flex: 1 1 120px; }
.directory-filters label:first-child { flex: 2 1 160px; }
.bar, .modes, .modes a, .record-actions, .record-name { display: flex; align-items: center; }
.bar { padding: 10px 16px; border-block: var(--line); gap: 12px; flex-wrap: wrap; font-size: 14px; }
.bar strong { margin-right: auto; }
.modes a { padding: 8px 10px; gap: 6px; border: var(--line); }
.modes [aria-current] { background: var(--background); color: var(--action); }
.table-scroll { overflow-x: auto; }
table { width: 100%; border-spacing: 0; border-collapse: separate; text-align: left; font-size: 14px; }
td, th { padding: 10px 12px; border-bottom: var(--line); }
thead th { font-size: 13px; color: var(--secondary); background: var(--header); }
tbody tr:hover { background: var(--hover); }
tbody td { overflow-wrap: anywhere; min-width: 85px; max-width: 250px; }
tbody th { min-width: 165px; }
.record-name { gap: 9px; }
.record-name a { min-width: 95px; overflow-wrap: anywhere; }
.record-name img { flex: none; height: 36px; object-fit: contain; }
.record-name .icon, .leaf { width: 25px; flex: none; }
.record-actions { gap: 4px; }
.record-actions .icon { border: var(--line); width: 34px; height: 34px; }
td:last-child, th:last-child { width: 1%; }
@media(max-width: 980px) {
    .actions-row { flex-basis: 100%; }
    table { min-width: 830px; }
}
@media(max-width: 600px) {
    .directory-filters { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); padding: 12px; }
    .directory-filters .actions-row { grid-column: span 2; }
}
</style>
