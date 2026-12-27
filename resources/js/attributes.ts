import { usePage } from '@inertiajs/vue3'
import { useAdmin } from './admin'
import type { Locale } from './i18n'
import type { Texts } from './directory'

export const kinds = ['select', 'boolean', 'number', 'text'] as const
export const flags = ['required', 'filterable', 'comparable'] as const
export type Kind = typeof kinds[number]
export type Flag = typeof flags[number]
export type Named = { id: number, name: Texts }
export type Option = Named & { slug: string, values_count: number }
export type Attribute = Option & { type: Kind, unit: string | null, options: Option[] }
export type Configuration = {
    linked: (Attribute & { pivot: Record<Flag, boolean> & { position: number } })[]
    available: (Named & { slug: string, type: Kind })[]
}
export type Change = {
    operation: 'structure' | 'removeOption' | 'deleteAttribute' | 'attach' | 'configure' | 'detach'
    [key: string]: string | number | boolean
}
export type AttributeImpact = {
    token: string, direct: number, filled: number, missing: number, incomplete: number,
    categories: number, filter_products: number, uses: number, options: number, visible: number, lost: number, gained: number, blocked: string | null
}
export function useAttributes() {
    const page = usePage<{ locale: Locale }>()
    const { store } = useAdmin()
    function label(item: Named) {
        return item.name[page.props.locale] || item.name.en || ''
    }
    function endpoint(id: number) {
        return store.value + '/admin/attributes/' + id
    }
    return { label, endpoint }
}
