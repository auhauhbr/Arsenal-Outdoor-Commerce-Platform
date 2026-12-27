import { usePage } from '@inertiajs/vue3'
import type { Locale } from './i18n'

export type Department = {
    slug: string
    name: string
    description: string
    image: string
    highlight: string | null
}

export type Product = {
    id: string
    name: string
    brand: string
    image: string
    alt: string
    description: string
    cents: number | null
    amount: number | null
    saving: number
    fresh: boolean
}

export type DialogPanel = 'help' | 'account' | 'cart' | 'about' | 'departments' | Product
export type Panel = DialogPanel | Department | 'sale' | 'search' | 'catalog'

export function useStore() {
    return usePage<{ locale: Locale, departments: Department[], selection?: { q?: string } }>()
}

export function catalogReturn(url: string) {
    const current = new URL(url, window.location.origin)
    const path = current.pathname.replace(/^\/[^/]+/, '')
    const from = path.startsWith('/catalog') ? path + current.search : current.searchParams.get('from')
    return from && /^\/catalog(?:\/[a-z0-9-]+)?(?:\?.*)?$/.test(from) ? from : ''
}
