import type { Product } from './gear'

export type FilterOption = { value: string, label: string, count: number }
export type FilterGroup = {
    key: string
    name: string | null
    unit: string | null
    type: 'brand' | 'category' | 'number' | 'boolean' | 'select' | 'text'
    options: FilterOption[]
}
export const sorts = ['featured', 'newest', 'name-asc', 'name-desc', 'price-asc', 'price-desc'] as const
export type Selection = {
    q?: string
    min?: string
    max?: string
    sale?: string
    filters?: Record<string, string[]>
    page?: string
    perPage?: string
    sort?: typeof sorts[number]
}
export type Catalog = {
    products: { items: Product[], total: number, current: number, last: number }
    selection: Selection
    groups: FilterGroup[]
}
