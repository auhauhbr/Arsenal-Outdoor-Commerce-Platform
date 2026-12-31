<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ChevronDown, ClipboardCheck, ExternalLink, Eye, ImageOff, Pencil } from '@lucide/vue'
import { ref } from 'vue'
import { useAdmin, type Diagnosis, type ListedProduct, type ProductFilters, type ProductRow } from '../../admin'
import { languages, useStoreText } from '../../i18n'

const props = defineProps<{ items: (ProductRow | ListedProduct | Diagnosis)[], listing?: boolean, selection?: ProductFilters, diagnostic?: boolean, selected?: string }>()
const { t, price } = useStoreText()
const { date, store, healthUrl, productsUrl } = useAdmin()
const expanded = ref(Number(props.selected))
</script>

<template>
    <div class="table-scroll" tabindex="0" role="region" :aria-label="t(diagnostic ? 'catalogHealth' : listing ? 'products' : 'recentProducts')">
        <table :class="{ listing }">
            <thead>
                <tr>
                    <th>{{ t('product') }}</th><th>SKU</th><th>{{ t('category') }}</th><th>{{ t('brand') }}</th><th>{{ t('status') }}</th>
                    <template v-if="diagnostic"><th>{{ t('quality') }}</th><th>{{ t('issues') }}</th></template>
                    <template v-else-if="listing">
                        <th>{{ t('original') }}</th><th>{{ t('effectivePrice') }}</th><th>{{ t('visibility') }}</th>
                    </template>
                    <th v-else>{{ t('updated') }}</th>
                    <th><span :class="{ 'sr-only': !listing }">{{ t(listing ? 'actions' : 'diagnosis') }}</span></th>
                </tr>
            </thead>
            <tbody>
                <template v-for="item in items" :key="item.id">
                    <tr :class="{ active: expanded === item.id }">
                        <th scope="row">
                            <div class="product-title">
                                <img v-if="item.image" :src="item.image" alt="" loading="lazy" width="38" height="38">
                                <span v-else class="placeholder"><ImageOff :size="18" :aria-label="t('issue_image')" /></span>
                                <span>{{ item.name }}<small v-if="listing">SKU · {{ item.sku }}</small></span>
                            </div>
                        </th>
                        <td>{{ item.sku }}</td><td>{{ item.category }}</td><td>{{ item.brand }}</td>
                        <td :class="item.status">{{ t(`status_${item.status}`) }}</td>
                        <template v-if="'quality' in item">
                            <td :class="item.quality">{{ t(`quality_${item.quality}`) }}</td>
                            <td class="count">{{ item.issues.length }}</td>
                            <td>
                                <button class="icon" :aria-label="t('inspect') + ' · ' + item.sku" :aria-expanded="expanded === item.id"
                                    :aria-controls="'findings-' + item.id" @click="expanded = expanded === item.id ? 0 : item.id">
                                    <ChevronDown :size="18" />
                                </button>
                            </td>
                        </template>
                        <template v-else>
                            <template v-if="'amount' in item">
                                <td class="money">{{ item.cents === null ? '—' : price(item.cents) }}</td>
                                <td class="money">{{ item.amount === null ? '—' : price(item.amount) }}
                                    <strong v-if="item.saving" class="ready">−{{ item.saving }}%</strong>
                                </td>
                                <td :class="item.publicSlug ? 'ready' : 'archived'">{{ t(item.publicSlug ? 'yes' : 'no') }}</td>
                            </template>
                            <td v-else><time v-if="item.updated" :datetime="item.updated">{{ date.format(new Date(item.updated)) }}</time><span v-else>—</span></td>
                            <td><div class="record-actions">
                                <template v-if="'canEdit' in item">
                                    <Link class="icon" :href="productsUrl(selection, '/' + item.id)" :title="t('viewEntry')"
                                        :aria-label="t('viewEntry') + ' · ' + item.sku"><Eye :size="18" /></Link>
                                    <Link v-if="item.canEdit" class="icon" :href="productsUrl(selection, '/' + item.id + '/edit')"
                                        :title="t('edit')" :aria-label="t('edit') + ' · ' + item.sku"><Pencil :size="18" /></Link>
                                </template>
                                <a v-if="'publicSlug' in item && item.publicSlug" class="icon" :title="t('viewStore')"
                                    :aria-label="t('viewStore') + ' · ' + item.sku" target="_blank" rel="noopener noreferrer"
                                    :href="store + '/products/' + encodeURIComponent(item.publicSlug)"><ExternalLink :size="18" /></a>
                                <Link class="icon" :aria-label="t('inspect') + ' · ' + item.sku" :title="t('inspect')"
                                :href="healthUrl({ product: String(item.id) })"><ClipboardCheck :size="18" /></Link>
                            </div></td>
                        </template>
                    </tr>
                    <tr v-if="'quality' in item" v-show="expanded === item.id" :id="'findings-' + item.id" class="findings">
                        <td colspan="8">
                            <div>
                                <strong>{{ t('diagnosis') }} · {{ item.sku }}</strong>
                                <p>{{ t(item.publicSlug ? 'visible' : 'notVisible') }}</p>
                                <p v-if="item.scheduled" class="attention">{{ t('scheduled') }}</p>
                                <ul v-if="item.issues.length">
                                    <li v-for="(issue, index) in item.issues" :key="index">
                                        <b :class="issue.blocking ? 'blocked' : 'attention'">{{ t(issue.blocking ? 'blocker' : 'editorial') }}</b>
                                        {{ t(`issue_${issue.code}`) }}
                                        <span v-if="issue.locale" :lang="issue.locale">· {{ languages[issue.locale] }}</span>
                                        <span v-if="issue.attribute">· {{ issue.attribute }}</span>
                                    </li>
                                </ul>
                                <p v-else>{{ t('noIssues') }}</p>
                                <a v-if="item.publicSlug" :href="store + '/products/' + encodeURIComponent(item.publicSlug)" target="_blank" rel="noopener noreferrer">
                                    {{ t('viewStore') }} <ExternalLink :size="15" />
                                </a>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</template>

<style scoped>
.table-scroll { overflow-x: auto; }
table { border-collapse: separate; border-spacing: 0; width: 100%; font-size: 14px; text-align: left; }
th, td { padding: 9px 12px; border-bottom: var(--line); min-width: 90px; max-width: 280px; overflow-wrap: anywhere; }
thead th { background: var(--header); color: var(--secondary); font-size: 13px; white-space: nowrap; }
th:first-child { min-width: 205px; }
th:nth-child(2) { min-width: 106px; }
td:nth-child(5), td:nth-child(6) { overflow-wrap: normal; }
th:last-child:not([colspan]), td:last-child:not([colspan]), td.count { min-width: 0; width: 1%; text-align: center; }
.record-actions { display: flex; justify-content: end; gap: 4px; }
.money strong { display: block; }
.money, time { white-space: nowrap; }
tbody tr:hover, .active { background: var(--hover); }
.product-title { display: flex; align-items: center; gap: 12px; }
.product-title img, .placeholder { flex: none; width: 38px; height: 38px; }
.product-title img { object-fit: contain; padding: 3px; background: var(--photo); }
.placeholder { display: grid; place-items: center; color: var(--secondary); background: var(--background); }
.icon { color: var(--action); border: var(--line); }
[aria-expanded=true] svg { transform: rotate(180deg); }
.findings td { background: var(--header); padding: 16px; }
.findings td > div { position: sticky; left: 16px; width: fit-content; max-width: min(100%, 100vw - 80px); display: grid; gap: 6px; }
.findings li { padding-block: 3px; }
.findings b { margin-right: 10px; }
.findings a { display: inline-flex; align-items: center; gap: 8px; width: fit-content; color: var(--action); padding: 6px; }
.product-title small { display: none; }
@media (max-width: 600px) {
    .listing tr > :nth-child(2) { display: none; }
    .listing th:first-child { min-width: calc(100vw - 130px); }
    .product-title small { display: block; color: var(--secondary); font-weight: normal; margin-top: 4px; }
}
@media (max-width: 1000px) {
    .listing .record-actions { display: grid; grid-template-columns: repeat(2, 34px); }
    th:last-child, td:last-child:not([colspan]) { position: sticky; right: 0; background: var(--surface); border-left: var(--line); padding: 6px; }
    thead th:last-child { background: var(--header); }
    .findings td > div { max-width: min(100vw - 80px, 380px); }
}
</style>
