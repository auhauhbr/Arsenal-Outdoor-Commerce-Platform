<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { ArrowLeft, Pencil, X } from '@lucide/vue'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useAdmin, type ProductFilters, type Status } from '../../admin'
import { useAttributes, type Configuration, type Named } from '../../attributes'
import AdminLayout from '../../components/AdminLayout.vue'
import ProductAttributeField from '../../components/admin/ProductAttributeField.vue'
import type { Texts } from '../../directory'
import { languages, useStoreText, type Locale } from '../../i18n'

type Category = Named & { specifications: Configuration['linked'] }
type Field = string | boolean | Texts
type Entry = {
    id: number, name: Texts, description: Texts, sku: string, slug: string, status: Status,
    category_id: number, brand_id: number, price_cents: number | null, discount: number,
    display_cents: number | null, images: string[], values: Record<number, Field>,
}
const props = defineProps<{
    entry: Entry | null, readonly: boolean, canEdit: boolean, selection: ProductFilters,
    categories: Category[], brands: { id: number, name: string }[], images: string[],
}>()
const { t, price } = useStoreText()
const { productsUrl, healthUrl } = useAdmin()
const { label } = useAttributes()
const entry = props.entry
const title = computed(() => props.readonly ? entry!.sku : t(entry ? 'editProduct' : 'newProduct'))
const tab = ref<Locale>('en')
const locales = Object.keys(languages) as Locale[]
const texts = (data?: Texts) => ({ en: data?.en ?? '', es: data?.es ?? '', 'pt-BR': data?.['pt-BR'] ?? '' })
const form = useForm({
    name: texts(entry?.name), description: texts(entry?.description), sku: entry?.sku ?? '', slug: entry?.slug ?? '',
    brand_id: entry?.brand_id ?? null, category_id: entry?.category_id ?? null,
    dollars: entry?.price_cents == null ? '' : (entry.price_cents / 100).toFixed(2),
    discount: entry?.discount ?? 0, values: { ...entry?.values } as Record<number, Field>, images: [] as string[],
})
const cents = computed(() => form.dollars === '' ? null : Math.round(Number(form.dollars) * 100))
const finalPrice = computed(() => {
    if (props.readonly) return entry!.display_cents
    if (cents.value === null || form.discount < 0 || form.discount > 100) return null
    return Math.floor((cents.value * (100 - form.discount) + 50) / 100)
})
const fields = computed(() => props.categories.find(c => c.id === form.category_id)?.specifications ?? [])
const allImages = computed(() => [...(entry?.images ?? []), ...form.images])
const available = computed(() => props.images.filter(path => !allImages.value.includes(path)))
const confirmed = ref(false)
watch(() => form.category_id, () => { confirmed.value = false })
const lost = computed(() => {
    const active = new Set(fields.value.map(field => field.id))
    const ids = Object.keys(form.values).map(Number).filter(id => {
        const value = form.values[id]
        const filled = typeof value === 'object' ? Object.values(value).some(text => text.trim()) : value !== ''
        return !active.has(id) && (filled || entry?.values[id] !== undefined)
    })
    if (!ids.length) return []
    const names = new Map(props.categories.flatMap(c => c.specifications.map(a => [a.id, label(a)] as const)))
    return ids.map(id => ({ id, name: names.get(id) }))
})

const slugEdited = ref(false)
function suggest(value: string) {
    if (entry || slugEdited.value || tab.value !== 'en') return
    form.slug = value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().replace(/[^a-z0-9]+/g, '-')
        .slice(0, 150).replace(/^-|-$/g, '')
}
function error(key: string) {
    return Object.entries(form.errors).find(([name]) => name === key || name.startsWith(key + '.'))?.[1]
}
function addImage(event: Event) {
    const select = event.target as HTMLSelectElement
    if (select.value) form.images.push(select.value)
    select.value = ''
}
function submit() {
    if (props.readonly || form.processing || (lost.value.length && !confirmed.value)) return
    form.transform(data => ({
        name: data.name, description: data.description, sku: data.sku, ...(!entry ? { slug: data.slug } : {}),
        category_id: data.category_id, brand_id: data.brand_id, images: data.images,
        price_cents: cents.value, discount: data.discount,
        values: Object.fromEntries(fields.value.filter(a => data.values[a.id] !== undefined).map(a => [a.id, data.values[a.id]])),
        discard: lost.value.map(a => a.id),
    }))
    form.submit(entry ? 'put' : 'post', productsUrl(props.selection, entry ? '/' + entry.id : ''), {
        onError: errors => {
            tab.value = locales.find(code => errors['name.' + code] || errors['description.' + code]) ?? tab.value
        },
    })
}

function beforeUnload(event: BeforeUnloadEvent) {
    if (!form.isDirty) return
    event.preventDefault()
    event.returnValue = true
}
function beforeHistory(event: NavigateEvent) {
    if (event.navigationType === 'traverse' && event.cancelable && form.isDirty && !window.confirm(t('leaveProduct'))) {
        event.preventDefault()
    }
}
const stop = router.on('before', event => {
    const { method, url } = event.detail.visit
    if (!form.isDirty || method === 'put' || (method === 'post' && url.pathname.endsWith('/products'))) return
    return window.confirm(t('leaveProduct'))
})
onMounted(() => {
    window.addEventListener('beforeunload', beforeUnload)
    window.navigation?.addEventListener('navigate', beforeHistory)
})
onBeforeUnmount(() => {
    stop()
    window.navigation?.removeEventListener('navigate', beforeHistory)
    window.removeEventListener('beforeunload', beforeUnload)
})
</script>

<template>
    <Head :title="title + ' — Arsenal'" />
    <AdminLayout>
        <div class="report directory">
            <Link class="return-link" :href="productsUrl(selection)"><ArrowLeft :size="16" />{{ t('backList') }}</Link>
            <div class="directory-head">
                <h1>{{ title }}</h1>
                <div class="actions-row">
                    <strong :class="entry?.status ?? 'draft'">{{ t(`status_${entry?.status ?? 'draft'}`) }}</strong>
                    <Link v-if="entry" :href="healthUrl({ product: String(entry.id) })">{{ t('inspect') }}</Link>
                    <Link v-if="entry && readonly && canEdit" class="primary" :href="productsUrl(selection, '/' + entry.id + '/edit')">
                        <Pencil :size="16" />{{ t('edit') }}
                    </Link>
                </div>
            </div>
            <form class="stack" @submit.prevent="submit">
                <div class="columns">
                    <div class="stack">
                        <section class="sheet">
                            <h2>{{ t('productInfo') }}</h2>
                            <div class="stack padded">
                                <div class="switches" role="group" :aria-label="t('language')">
                                    <button v-for="code in locales" :key="code" type="button" :aria-pressed="tab === code"
                                        :aria-label="languages[code]" @click="tab = code">{{ code.toUpperCase() }}</button>
                                </div>
                                <label>{{ t('name') }} · {{ languages[tab] }}
                                    <input v-model="form.name[tab]" :name="'name.' + tab" :lang="tab" maxlength="255" :readonly="readonly"
                                        @input="suggest(($event.target as HTMLInputElement).value)">
                                    <span class="blocked">{{ error('name.' + tab) }}</span>
                                </label>
                                <label>{{ t('description') }} · {{ languages[tab] }}
                                    <textarea v-model="form.description[tab]" :name="'description.' + tab" :lang="tab"
                                        rows="3" maxlength="5000" :readonly="readonly" />
                                    <span class="blocked">{{ error('description.' + tab) }}</span>
                                </label>
                                <div class="line">
                                    <label>SKU *
                                        <input v-model.trim="form.sku" name="sku" maxlength="80" :readonly="readonly" required>
                                        <span class="blocked">{{ error('sku') }}</span>
                                    </label>
                                    <label>{{ t('slug') }} {{ entry ? '· ' + t('fixedSlug') : '*' }}
                                        <input v-model.trim="form.slug" name="slug" maxlength="150" :readonly="!!entry" required @input="slugEdited = true">
                                        <span class="blocked">{{ error('slug') }}</span>
                                    </label>
                                </div>
                                <div class="line">
                                    <label>{{ t('brand') }} *
                                        <select v-model="form.brand_id" name="brand_id" required :disabled="readonly">
                                            <option :value="null">{{ t('choose') }}</option>
                                            <option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option>
                                        </select>
                                        <span class="blocked">{{ error('brand_id') }}</span>
                                    </label>
                                    <label>{{ t('category') }} *
                                        <select v-model="form.category_id" name="category_id" required :disabled="readonly">
                                            <option :value="null">{{ t('choose') }}</option>
                                            <option v-for="category in categories" :key="category.id" :value="category.id">{{ label(category) }}</option>
                                        </select>
                                        <span class="blocked">{{ error('category_id') }}</span>
                                    </label>
                                </div>
                                <label v-if="lost.length" class="loss">
                                    <input v-model="confirmed" type="checkbox" required>
                                    {{ t('confirmLoss') }} · {{ lost.map(a => a.name).join(', ') }}
                                </label>
                            </div>
                        </section>
                        <section class="sheet">
                            <h2>{{ t('productPrices') }}</h2>
                            <div class="padded stack">
                                <div class="line">
                                    <label>{{ t('original') }} (USD)
                                        <input :value="form.dollars" name="price" type="number" min="0" max="21474836.47" step="0.01"
                                            :readonly="readonly" @input="form.dollars = ($event.target as HTMLInputElement).value">
                                        <span class="blocked">{{ error('price_cents') }}</span>
                                    </label>
                                    <label>{{ t('productDiscount') }}
                                        <input v-model="form.discount" name="discount" type="number" min="0" max="100" required :readonly="readonly">
                                        <span class="blocked">{{ error('discount') }}</span>
                                    </label>
                                </div>
                                <output>{{ t('effectivePrice') }} · <strong class="accent">{{ finalPrice === null ? '—' : price(finalPrice) }}</strong></output>
                            </div>
                        </section>
                    </div>
                    <div class="stack">
                        <section class="sheet">
                            <h2>{{ t('attributeList') }}</h2>
                            <div class="stack padded">
                                <p v-if="!fields.length">{{ t(form.category_id ? 'emptyFields' : 'selectCategory') }}</p>
                                <p v-else-if="fields.some(a => a.pivot.required)">{{ t('publicationFields') }}</p>
                                <div v-for="a in fields" :key="a.id">
                                    <ProductAttributeField :item="a" :readonly="readonly" :required="a.pivot.required" :enforce="entry?.status === 'published'"
                                        :model-value="a.type === 'text' ? '' : form.values[a.id] as string | boolean"
                                        :translations="a.type === 'text' ? form.values[a.id] as Texts : undefined"
                                        @update:model-value="form.values[a.id] = $event" @update:translations="form.values[a.id] = $event" />
                                    <span class="blocked">{{ error('values.' + a.id) }}</span>
                                </div>
                            </div>
                        </section>
                        <section class="sheet">
                            <h2>{{ t('productImages') }}</h2>
                            <div class="stack padded">
                                <label v-if="!readonly && available.length">{{ t('addImage') }}
                                    <select name="image" @change="addImage">
                                        <option value="">{{ t('choose') }}</option>
                                        <option v-for="path in available" :key="path" :value="path">{{ path.split('/').pop() }}</option>
                                    </select>
                                </label>
                                <div class="gallery">
                                    <div v-for="path in allImages" :key="path">
                                        <img :src="path" :alt="path.split('/').pop()" width="90" height="90">
                                        <button v-if="form.images.includes(path)" type="button" :aria-label="t('undoImage')"
                                            @click="form.images.splice(form.images.indexOf(path), 1)"><X :size="16" /></button>
                                    </div>
                                </div>
                                <span v-if="error('images')" class="blocked">{{ error('images') }}</span>
                                <span v-if="!allImages.length" class="attention">{{ t('issue_image') }}</span>
                            </div>
                        </section>
                    </div>
                </div>
                <p v-if="form.hasErrors" role="alert" class="feedback blocked">{{ Object.values(form.errors)[0] }}</p>
                <div v-if="!readonly" class="actions-row">
                    <Link :href="productsUrl(selection)">{{ t('cancel') }}</Link>
                    <button class="primary" :disabled="form.processing">{{ t('save') }}</button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>

<style scoped>
.return-link, .loss { display: inline-flex; align-items: center; width: fit-content; gap: 8px; color: var(--secondary); }
.columns { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: start; gap: 16px; }
.directory .stack { grid-template-columns: minmax(0, 1fr); align-content: start; }
.directory .line { align-items: start; }
.directory .loss { color: var(--attention); }
.loss input { flex: none; }
.gallery { display: flex; flex-wrap: wrap; gap: 10px; }
.gallery:empty { display: none; }
.gallery div { position: relative; }
.gallery img { background: var(--photo); object-fit: contain; padding: 5px; }
.gallery button { position: absolute; top: 0; right: 0; background: var(--header); color: var(--action); padding: 5px; }
select:disabled { opacity: 1; color: var(--secondary); }
h1 { overflow-wrap: anywhere; }
@media (max-width: 1050px) {
    .columns { grid-template-columns: minmax(0, 1fr); }
}
@media (max-width: 600px) {
    .directory .line label { flex-basis: 100%; }
}
</style>
