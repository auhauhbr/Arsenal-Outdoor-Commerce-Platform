<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ArrowLeft, Pencil } from '@lucide/vue'
import { computed, ref, useTemplateRef } from 'vue'
import AdminLayout from '../../components/AdminLayout.vue'
import CategoryAttributes from '../../components/admin/CategoryAttributes.vue'
import type { Configuration } from '../../attributes'
import ImpactDialog from '../../components/admin/ImpactDialog.vue'
import { useAdmin } from '../../admin'
import { useDirectory, type Directory, type Entry, type Texts } from '../../directory'
import { languages, useStoreText, type Locale } from '../../i18n'

const props = defineProps<{
    directory: Directory, entry: Entry | null, readonly: boolean, canChangeStatus: boolean, canMove: boolean,
    notice?: string, manage: boolean, specifications?: Configuration,
    parents: { id: number, label: string }[], images: string[], highlights: string[],
}>()
const { t } = useStoreText()
const { category, url } = useDirectory()
const { healthUrl, date } = useAdmin()
const dialog = useTemplateRef('dialog')
const tab = ref<Locale>('en')
const locales = Object.keys(languages) as Locale[]
const title = computed(() => props.readonly ? props.entry!.label : category.value
    ? t(props.entry ? 'editCategory' : 'newCategory') : t(props.entry ? 'editBrand' : 'newBrand'))
const texts = (fields?: Texts) => ({ en: fields?.en ?? '', es: fields?.es ?? '', 'pt-BR': fields?.['pt-BR'] ?? '' })
const form = useForm({
    brand: typeof props.entry?.name === 'string' ? props.entry.name : '',
    name: texts(typeof props.entry?.name === 'object' ? props.entry.name : undefined),
    description: texts(props.entry?.description),
    slug: props.entry?.slug ?? '', active: props.entry?.active ?? false,
    position: props.entry?.position ?? 0, parent_id: props.entry?.parent_id ?? null as number | null,
    image: props.entry?.image ?? props.images[0], highlight_image: props.entry?.highlight_image ?? null as string | null,
})
const slugEdited = ref(false)
function suggest(value: string) {
    if (props.entry || slugEdited.value) return
    form.slug = value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().replace(/[^a-z0-9]+/g, '-')
        .slice(0, 120).replace(/^-|-$/g, '')
}
function assetLabel(path: string) {
    return path === '/mark.svg' ? t('defaultImage') : path.split('/').pop()
}
const moving = computed(() => !!props.entry && category.value && props.canMove && props.entry.parent_id !== form.parent_id)
function submit() {
    if (form.processing || props.readonly) return
    if (moving.value && props.entry) {
        const label = props.parents.find(p => p.id === form.parent_id)?.label ?? t('root')
        dialog.value?.open(props.entry, 'move', form.parent_id, label)
    } else save()
}
function save(token?: string) {
    form.transform(data => ({
        ...(category.value ? {
            name: data.name, description: data.description, position: data.position,
            image: data.image, highlight_image: data.highlight_image,
            ...(!props.entry || moving.value ? { parent_id: data.parent_id } : {}),
        } : { name: data.brand }),
        ...(!props.entry ? { slug: data.slug, ...(props.canChangeStatus ? { active: data.active } : {}) } : {}),
        ...(token ? { token } : {}),
    }))
    form.submit(props.entry ? 'put' : 'post', url(props.entry ? '/' + props.entry.id : ''), {
        onError: errors => {
            if (errors.impact) {
                dialog.value?.refresh(errors.impact)
                return
            }
            dialog.value?.close()
            tab.value = locales.find(code => errors['name.' + code] || errors['description.' + code]) ?? tab.value
        },
    })
}
</script>

<template>
    <Head :title="title + ' — Arsenal'" />
    <AdminLayout>
        <div class="report directory">
            <Link class="return-link" :href="url()"><ArrowLeft :size="16" />{{ t('backList') }}</Link>
            <div class="directory-head">
                <h1>{{ title }}</h1>
                <Link v-if="readonly && entry" class="primary" :href="url('/' + entry.id + '/edit')"><Pencil :size="16" />{{ t('edit') }}</Link>
            </div>
            <p v-if="notice" role="status" class="feedback ready">{{ notice }}</p>
            <p v-if="$page.props.errors.impact" role="alert" class="feedback blocked">{{ $page.props.errors.impact }}</p>
            <section v-if="entry && readonly" class="sheet details">
                <div v-if="specifications"><a class="accent" href="#attributes">{{ t('attributeList') }} · {{ specifications.linked.length }}</a></div>
                <div><span>{{ t('state') }}</span><strong :class="entry.active ? 'ready' : 'archived'">{{ t(entry.active ? 'active' : 'inactive') }}</strong></div>
                <div v-if="category"><span>{{ t('effective') }}</span>{{ t(entry.effective ? 'active' : entry.active ? 'inherited' : 'inactive') }}</div>
                <div><span>{{ t('products') }}</span>
                    <Link :href="healthUrl(category ? { category: String(entry.id) } : { brand: String(entry.id) })">
                        {{ entry.products_count }} · {{ t('catalogHealth') }}
                    </Link>
                </div>
                <div><span>{{ t('visibleCount') }}</span>{{ entry.visible_count }}</div>
                <div><span>{{ t('updated') }}</span>{{ entry.updated_at ? date.format(new Date(entry.updated_at)) : '—' }}</div>
            </section>
            <form novalidate @submit.prevent="submit">
                <div class="fields" :class="{ split: category }">
                    <section v-if="category" class="sheet">
                        <h2>{{ t('translations') }}</h2>
                        <div class="field-body">
                            <div class="tabs-row" role="group" :aria-label="t('language')">
                                <button v-for="code in locales" :key="code" type="button" :aria-pressed="tab === code"
                                    :aria-label="languages[code]" @click="tab = code">
                                    {{ code.toUpperCase() }}
                                    <span v-if="!form.name[code].trim() || !form.description[code].trim()" class="attention" :title="t('incompleteLocale')">•</span>
                                </button>
                            </div>
                            <label>{{ t('name') }} · {{ languages[tab] }} {{ tab === 'en' ? '*' : '' }}
                                <input v-model="form.name[tab]" :name="'name.' + tab" :lang="tab" :readonly="readonly" :required="tab === 'en'"
                                    maxlength="255" @input="tab === 'en' && suggest(($event.target as HTMLInputElement).value)">
                                <span v-if="form.errors[`name.${tab}`]" class="blocked">{{ form.errors[`name.${tab}`] }}</span>
                            </label>
                            <label>{{ t('description') }} · {{ languages[tab] }}
                                <textarea v-model="form.description[tab]" :name="'description.' + tab" :lang="tab" :readonly="readonly" rows="6" maxlength="5000" />
                                <span v-if="form.errors[`description.${tab}`]" class="blocked">{{ form.errors[`description.${tab}`] }}</span>
                            </label>
                            <span v-if="!form.name[tab].trim() || !form.description[tab].trim()" class="attention">{{ t('incompleteLocale') }} · {{ languages[tab] }}</span>
                        </div>
                    </section>
                    <section class="sheet">
                        <h2>{{ t(category ? 'category' : 'brand') }}</h2>
                        <div class="field-body">
                            <label v-if="!category">{{ t('name') }} *
                                <input v-model="form.brand" name="name" :readonly="readonly" required maxlength="120" @input="suggest(($event.target as HTMLInputElement).value)">
                                <span v-if="form.errors.name" class="blocked">{{ form.errors.name }}</span>
                            </label>
                            <label>{{ t('slug') }} *
                                <input v-model="form.slug" name="slug" :readonly="!!entry" required maxlength="120" @input="slugEdited = true">
                                <span v-if="form.errors.slug" class="blocked">{{ form.errors.slug }}</span>
                                <small v-else>{{ t('fixedSlug') }}</small>
                            </label>
                            <template v-if="category">
                                <div class="hierarchy">
                                    <label>{{ t('parent') }}
                                        <input v-if="readonly || (entry && !canMove)" readonly :value="entry?.parent_name ?? t('root')">
                                        <select v-else v-model="form.parent_id" name="parent_id">
                                            <option :value="null">{{ t('root') }}</option>
                                            <option v-for="p in parents" :key="p.id" :value="p.id">{{ p.label }}</option>
                                        </select>
                                        <span v-if="form.errors.parent_id" class="blocked">{{ form.errors.parent_id }}</span>
                                    </label>
                                    <label>{{ t('position') }}
                                        <input v-model.number="form.position" type="number" name="position" min="0" max="2147483647" :readonly="readonly">
                                        <span v-if="form.errors.position" class="blocked">{{ form.errors.position }}</span>
                                    </label>
                                </div>
                                <div class="asset">
                                    <img :src="form.image" alt="" width="58" height="58">
                                    <label>{{ t('categoryImage') }}
                                        <select v-model="form.image" name="image" :disabled="readonly">
                                            <option v-for="path in images" :key="path" :value="path">{{ assetLabel(path) }}</option>
                                        </select>
                                        <span v-if="form.errors.image" class="blocked">{{ form.errors.image }}</span>
                                    </label>
                                </div>
                                <div class="asset">
                                    <img v-if="form.highlight_image" :src="form.highlight_image" alt="" width="58" height="58">
                                    <span v-else class="no-image">—</span>
                                    <label>{{ t('highlightImage') }} · {{ t('optional') }}
                                        <select v-model="form.highlight_image" name="highlight_image" :disabled="readonly">
                                            <option :value="null">{{ t('noImage') }}</option>
                                            <option v-for="path in highlights" :key="path" :value="path">{{ assetLabel(path) }}</option>
                                        </select>
                                        <span v-if="form.errors.highlight_image" class="blocked">{{ form.errors.highlight_image }}</span>
                                    </label>
                                </div>
                            </template>
                            <label v-if="!entry && canChangeStatus" class="check"><input v-model="form.active" type="checkbox" name="active">{{ t('active') }}</label>
                            <p v-else-if="!entry" class="attention">{{ t('approval') }}</p>
                            <p v-else-if="!readonly">{{ t('state') }} · {{ t(entry.active ? 'active' : 'inactive') }}</p>
                        </div>
                    </section>
                </div>
                <p v-if="form.hasErrors" role="alert" class="feedback blocked">{{ Object.values(form.errors)[0] }}</p>
                <div v-if="!readonly" class="actions-row">
                    <Link :href="url()">{{ t('cancel') }}</Link>
                    <button class="primary" :disabled="form.processing">{{ t(moving ? 'previewImpact' : 'save') }}</button>
                </div>
            </form>
            <CategoryAttributes v-if="entry && specifications" :category="entry.id" :config="specifications" :manage="manage" />
            <ImpactDialog v-else ref="dialog" @move="save" />
        </div>
    </AdminLayout>
</template>

<style scoped>
.return-link { display: inline-flex; width: fit-content; align-items: center; gap: 8px; color: var(--secondary); }
.details { display: flex; flex-wrap: wrap; gap: 22px 38px; padding: 16px; }
.details span { display: block; margin-bottom: 6px; color: var(--secondary); font-size: 13px; }
.details a { color: var(--action); }
.fields { display: grid; gap: 16px; grid-template-columns: minmax(0, 650px); }
.fields.split { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.field-body { display: grid; grid-template-columns: minmax(0, 1fr); padding: 18px; gap: 18px; }
.tabs-row { display: flex; border-bottom: var(--line); }
.tabs-row button { font: 500 16px var(--display); padding: 9px 15px; border-bottom: 2px solid transparent; }
.tabs-row [aria-pressed=true] { color: var(--action); border-color: currentColor; }
.hierarchy { display: grid; grid-template-columns: minmax(0,1fr) 100px; gap: 12px; }
.asset { display: grid; grid-template-columns: 58px minmax(0, 1fr); align-items: center; gap: 14px; }
.asset img, .no-image { width: 58px; height: 58px; object-fit: contain; background: var(--background); }
.no-image { display: grid; place-items: center; }
.check { display: flex; gap: 9px; align-items: center; }
.check input { accent-color: var(--action); width: 18px; height: 18px; }
.actions-row { margin-top: 18px; }
small { font-weight: normal; font-size: 12px; }
@media(max-width: 1050px) { .fields.split { grid-template-columns: minmax(0, 1fr); } }
@media(max-width: 600px) { .field-body { padding: 14px; } }
</style>
