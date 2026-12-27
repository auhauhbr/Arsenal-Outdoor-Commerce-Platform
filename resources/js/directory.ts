import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import { useAdmin } from './admin'
import type { Locale } from './i18n'

export type Directory = 'brands' | 'categories' | 'attributes'
export type Filters = Partial<Record<'q' | 'state' | 'sort' | 'direction' | 'view' | 'page' | 'category' | 'kind' | 'linked' | 'used', string>>
export type Texts = Partial<Record<Locale, string>>
export type Entry = {
    id: number, label: string, name?: string | Texts, slug: string, active: boolean, effective: boolean,
    products_count: number, visible_count?: number, updated_at: string | null,
    position?: number, parent_id?: number | null, parent_name?: string | null,
    description?: Texts, image?: string, highlight_image?: string | null,
}
export type Operation = 'activate' | 'deactivate' | 'move' | 'delete'
export type Impact = {
    token: string, direct: number, indirect: number, visible: number, lost: number, gained: number,
    descendants: number, changed: number, attributes: number, deletable: boolean, effective: boolean,
}
export function useDirectory() {
    const page = usePage<{ directory: Directory, selection: Filters }>()
    const { store } = useAdmin()
    const category = computed(() => page.props.directory === 'categories')
    const base = computed(() => store.value + '/admin/' + page.props.directory)
    function url(path = '', change: Filters = {}) {
        const query = new URLSearchParams()
        for (const [key, value] of Object.entries({ ...page.props.selection, ...change })) {
            if (value) query.set(key, value)
        }
        return base.value + path + (query.size ? '?' + query : '')
    }
    return { category, base, url }
}
