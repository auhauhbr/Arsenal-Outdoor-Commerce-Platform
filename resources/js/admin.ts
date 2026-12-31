import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import type { Locale } from './i18n'

export const statuses = ['published', 'draft', 'archived'] as const
export const qualities = ['ready', 'attention', 'blocked'] as const
export const issues = ['image', 'translation', 'attributes', 'hidden', 'name', 'description', 'brand', 'category'] as const
export type Status = typeof statuses[number]
export type Quality = typeof qualities[number]
export type Issue = typeof issues[number]
export type Overview = Record<Status | 'total', number>
export type Health = Record<Quality | 'image' | 'translation' | 'attributes' | 'hidden', number>
export type Group = { id: number, name: string, total: number, active: boolean }
export type Groups = { categories: Group[], brands: Group[] }
export type Coverage = { locale: Locale, complete: number, expected: number, percent: number }
export type ProductRow = {
    id: number, sku: string, name: string, image: string | null, category: string, brand: string,
    status: Status, updated: string | null,
}
export type ListedProduct = ProductRow & {
    canEdit: boolean, publicSlug: string | null, cents: number | null, amount: number | null, saving: number,
}
export type ProductFilters = Pick<Selection, 'q' | 'category' | 'brand' | 'status' | 'page'> & {
    min?: string, max?: string, sale?: string, sort?: string, perPage?: string,
}
type Finding = { code: Exclude<Issue, 'hidden' | 'translation'>, blocking: boolean, attribute?: string, locale?: Locale }
export type Diagnosis = ProductRow & { quality: Quality, issues: Finding[], publicSlug: string | null, scheduled: boolean }
export type Selection = {
    q?: string, quality?: Quality, issue?: Issue, translation?: Locale, status?: Status,
    category?: string, brand?: string, product?: string, page?: string,
}

export function useAdmin() {
    const page = usePage<{ locale: Locale }>()
    const store = computed(() => '/' + page.props.locale.toLowerCase())
    const date = computed(() => new Intl.DateTimeFormat(page.props.locale, { dateStyle: 'medium', timeStyle: 'short' }))
    const number = computed(() => new Intl.NumberFormat(page.props.locale))
    function catalogUrl(path: string, filters: Selection | ProductFilters) {
        const params = new URLSearchParams()
        for (const [key, value] of Object.entries(filters)) {
            if (value) params.set(key, value)
        }
        return store.value + '/admin/' + path + (params.size ? '?' + params : '')
    }
    const healthUrl = (filters: Selection = {}) => catalogUrl('catalog-health', filters)
    const productsUrl = (filters: ProductFilters = {}, path = '') => catalogUrl('products' + path, filters)
    return { store, date, number, healthUrl, productsUrl }
}
