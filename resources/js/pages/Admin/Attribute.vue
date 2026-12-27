<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { ArrowLeft, Pencil, Plus, Trash2 } from '@lucide/vue'
import { computed, ref, useTemplateRef, watch } from 'vue'
import AdminLayout from '../../components/AdminLayout.vue'
import AttributeName from '../../components/admin/AttributeName.vue'
import AttributeType from '../../components/admin/AttributeType.vue'
import ImpactDialog from '../../components/admin/ImpactDialog.vue'
import { useAttributes, type Attribute, type Named, type Option, type Kind } from '../../attributes'
import { useDirectory } from '../../directory'
import { useAdmin } from '../../admin'
import { useStoreText, type Locale } from '../../i18n'

const props = defineProps<{ item: Attribute & { categories: Named[] } | null, readonly: boolean, manage: boolean, notice?: string }>()
const { t } = useStoreText()
const { label } = useAttributes()
const { url } = useDirectory()
const { store } = useAdmin()
const page = usePage()
const dialog = useTemplateRef('dialog')
const kind = ref<Kind>(props.item?.type ?? 'select')
const unit = ref(props.item?.unit ?? '')
const title = computed(() => !props.item ? t('newAttribute') : props.readonly ? label(props.item) : t('editAttribute'))
const option = ref<Option | null>()
const busy = ref(false)
const changed = computed(() => kind.value !== props.item?.type || (kind.value === 'number' && unit.value !== (props.item?.unit ?? '')))
watch(() => props.item?.type, () => { option.value = undefined })

function save(name: Record<Locale,string>, slug: string) {
    const item = props.item
    const editingOption = option.value !== undefined
    const creating = !item || (editingOption && !option.value)
    const path = !item ? '' : '/' + item.id + (editingOption ? '/options' + (option.value ? '/' + option.value.id : '') : '')
    busy.value = true
    router.visit(url(path), {
        method: creating ? 'post' : 'put', preserveState: 'errors',
        data: { name, ...(creating ? { slug } : {}), ...(!item ? { type: kind.value, ...(kind.value === 'number' ? { unit: unit.value } : {}) } : {}) },
        onFinish: () => { busy.value = false },
    })
}
function structure() {
    if (!props.item) return
    const previous = t(props.item.type) + ' ' + (props.item.unit ?? '')
    const next = t(kind.value) + ' ' + (kind.value === 'number' ? unit.value : '')
    dialog.value?.openAttribute(props.item.id, label(props.item) + ' · ' + previous + ' → ' + next, {
        operation: 'structure', type: kind.value, ...(kind.value === 'number' ? { unit: unit.value } : {}),
    })
}
</script>

<template>
    <Head :title="title + ' — Arsenal'" />
    <AdminLayout>
        <div class="report directory">
            <Link class="actions-row" :href="url()"><ArrowLeft :size="16" />{{ t('backList') }}</Link>
            <div class="directory-head">
                <h1>{{ title }}</h1>
                <Link v-if="item && readonly" class="primary" :href="url('/'+item.id+'/edit')"><Pencil :size="16" />{{ t('edit') }}</Link>
            </div>
            <p v-if="notice" role="status" class="feedback ready">{{ notice }}</p>
            <p v-if="Object.keys(page.props.errors).length" role="alert" class="feedback blocked">{{ Object.values(page.props.errors).join(' ') }}</p>
            <div class="pair">
                <section class="sheet">
                    <h2>{{ t('translations') }}</h2>
                    <AttributeName :initial="item?.name" :slug="item?.slug" :readonly="readonly" @save="save">
                        <AttributeType v-if="!item" v-model:kind="kind" v-model:unit="unit" creating />
                        <p v-else>{{ t(item.type) }} {{ item.unit }} · {{ t('products') }} · {{ item.values_count }}</p>
                        <div v-if="!readonly" class="actions-row">
                            <button class="primary" :disabled="busy">{{ t('save') }}</button>
                            <Link :href="url(item ? '/'+item.id : '')">{{ t('cancel') }}</Link>
                        </div>
                    </AttributeName>
                </section>
                <section v-if="item && !readonly && manage" class="sheet">
                    <h2>{{ t('structure') }}</h2>
                    <form class="stack padded" @submit.prevent="structure">
                        <AttributeType v-model:kind="kind" v-model:unit="unit" />
                        <button class="primary" :disabled="!changed">{{ t('previewImpact') }}</button>
                    </form>
                </section>
                <section v-else-if="item" class="sheet">
                    <h2>{{ t('categories') }} · {{ item.categories.length }}</h2>
                    <div v-if="item.categories.length" class="padded stack">
                        <Link v-for="c in item.categories" :key="c.id" class="accent names" :href="store + '/admin/categories/' + c.id + '#attributes'">{{ label(c) }}</Link>
                    </div>
                    <p v-else class="message">{{ t('emptyDirectory') }}</p>
                </section>
            </div>
            <section v-if="readonly && item?.type === 'select'" class="sheet">
                <div class="directory-head padded">
                    <h2>{{ t('options') }} · {{ item.options.length }}</h2>
                    <button v-if="manage" class="primary" @click="option = null"><Plus :size="16" />{{ t('addOption') }}</button>
                </div>
                <div v-if="option !== undefined" class="option-editor">
                    <h2>{{ t(option ? 'editOption' : 'addOption') }}</h2>
                    <AttributeName :key="option?.id ?? 0" :initial="option?.name" :slug="option?.slug" @save="save">
                        <div class="actions-row">
                            <button class="primary" :disabled="busy">{{ t('save') }}</button>
                            <button type="button" @click="option = undefined">{{ t('cancel') }}</button>
                        </div>
                    </AttributeName>
                </div>
                <div v-if="item.options.length" class="table-scroll" tabindex="0" role="region" :aria-label="t('options')">
                    <table>
                        <thead><tr><th>{{ t('name') }}</th><th>{{ t('slug') }}</th><th>{{ t('products') }}</th><th>{{ t('actions') }}</th></tr></thead>
                        <tbody><tr v-for="o in item.options" :key="o.id">
                            <th scope="row" class="names">{{ label(o) }}</th><td>{{ o.slug }}</td><td>{{ o.values_count }}</td>
                            <td><div class="record-actions">
                                <button class="icon" :aria-label="t('editOption') + ' · ' + label(o)" @click="option = o"><Pencil :size="16" /></button>
                                <button v-if="manage" class="icon blocked" :aria-label="t('removeOption') + ' · ' + label(o)"
                                    @click="dialog?.openAttribute(item.id, label(o), { operation: 'removeOption', option_id: o.id })"><Trash2 :size="16" /></button>
                            </div></td>
                        </tr></tbody>
                    </table>
                </div>
                <p v-else class="message">{{ t('emptyDirectory') }}</p>
            </section>
            <ImpactDialog ref="dialog" />
        </div>
    </AdminLayout>
</template>

<style scoped>
.pair { align-items: start; }
.option-editor { border-block: var(--line); background: var(--header); }
.option-editor form { max-width: 620px; }
.directory-head h2 { padding: 0; border: none; }
</style>
