<script setup lang="ts">
import { useAttributes, type Change, type AttributeImpact } from '../../attributes'
import { router } from '@inertiajs/vue3'
import { X } from '@lucide/vue'
import { computed, ref, useTemplateRef } from 'vue'
import { useDirectory, type Entry, type Impact, type Operation } from '../../directory'
import { useStoreText } from '../../i18n'

const emit = defineEmits<{ move: [token: string] }>()
const { base, category, url } = useDirectory()
const { t } = useStoreText()
const dialog = useTemplateRef('dialog')
const { endpoint } = useAttributes()
const change = ref<{ id: number, label: string, data: Change, query: string }>()
const assessment = ref<AttributeImpact>()
const entry = ref<Entry>()
const operation = ref<Operation>('delete')
const impact = ref<Impact>()
const summary = computed(() => assessment.value ?? impact.value)
const error = ref('')
const busy = ref(false)
const nextParent = ref<number | null>(null)
const parentLabel = ref('')
let sequence = 0

async function preview(path: string, params: URLSearchParams, warning: string) {
    const visit = ++sequence
    assessment.value = undefined
    impact.value = undefined
    error.value = warning
    busy.value = false
    dialog.value?.showModal()
    try {
        const response = await fetch(path + '/impact?' + params, {
            headers: { Accept: 'application/json' }, cache: 'no-store',
        })
        const result = await response.json()
        if (visit !== sequence) return
        if (!response.ok) {
            error.value = result.errors?.impact?.[0] ?? result.errors?.unit?.[0] ?? result.errors?.parent_id?.[0] ?? t('failedImpact')
        } else if (change.value) assessment.value = result
        else impact.value = result
    } catch {
        if (visit === sequence) error.value = t('failedImpact')
    }
}

function openAttribute(id: number, label: string, data: Change, query = '', warning = '') {
    change.value = { id, label, data, query }
    entry.value = undefined
    const params = new URLSearchParams()
    for (const [key, value] of Object.entries(data)) {
        params.set(key, typeof value === 'boolean' ? String(Number(value)) : String(value))
    }
    preview(endpoint(id), params, warning)
}

function open(item: Entry, action: Operation, parent: number | null = null, label = '', warning = '') {
    change.value = undefined
    entry.value = item
    operation.value = action
    nextParent.value = parent
    parentLabel.value = label
    const params = new URLSearchParams({ operation: action })
    if (action === 'move') params.set('parent_id', parent?.toString() ?? '')
    preview(base.value + '/' + item.id, params, warning)
}

function refresh(message: string) {
    if (entry.value) open(entry.value, operation.value, nextParent.value, parentLabel.value, message)
}

function close() {
    busy.value = false
    dialog.value?.close()
}

function confirm() {
    if (busy.value) return
    if (change.value && assessment.value && !assessment.value.blocked) {
        const { id, data, label, query } = change.value
        busy.value = true
        router.patch(endpoint(id) + '/changes' + query, { ...data, token: assessment.value.token }, {
            preserveScroll: true,
            onSuccess: close,
            onError: errors => { openAttribute(id, label, data, query, errors.impact || t('failedImpact')) },
            onFinish: () => { busy.value = false },
        })
        return
    }
    if (!entry.value || !impact.value) return
    busy.value = true
    const token = impact.value.token
    if (operation.value === 'move') return emit('move', token)
    const remove = operation.value === 'delete'
    router.visit(url('/' + entry.value.id + (remove ? '' : '/status')), {
        method: remove ? 'delete' : 'patch',
        data: remove ? { token } : { token, active: operation.value === 'activate' },
        preserveState: true, preserveScroll: true,
        onSuccess: close,
        onError: errors => refresh(errors.impact || errors.token || t('failedImpact')),
        onFinish: () => { busy.value = false },
    })
}
defineExpose({ openAttribute, open, refresh, close })
</script>

<template>
    <dialog ref="dialog" aria-labelledby="impact-title" @cancel="busy && $event.preventDefault()">
        <header>
            <h2 id="impact-title">{{ t('previewImpact') }}</h2>
            <button class="icon" :disabled="busy" :aria-label="t('close')" @click="close"><X :size="18" /></button>
        </header>
        <p v-if="change"><strong>{{ t(change.data.operation) }}</strong> · {{ change.label }}</p>
        <template v-else>
            <p><strong>{{ t(operation) }}</strong> · {{ entry?.label }}</p>
            <p v-if="operation === 'move'">{{ t('parent') }} · {{ parentLabel }}</p>
        </template>
        <p v-if="error" role="alert" class="attention">{{ error }}</p>
        <dl v-if="summary">
            <dt>{{ t('direct') }}</dt><dd>{{ summary.direct }}</dd>
            <template v-if="assessment && change">
                <dt>{{ t('categories') }}</dt><dd>{{ assessment.categories }}</dd>
                <dt>{{ t('filled') }}</dt><dd>{{ assessment.filled }}</dd>
                <dt>{{ t('missingValue') }}</dt><dd>{{ assessment.missing }}</dd>
                <dt>{{ t('incomplete') }}</dt><dd>{{ assessment.incomplete }}</dd>
                <template v-if="change.data.field === 'filterable'">
                    <dt>{{ t('filterProducts') }}</dt><dd>{{ assessment.filter_products }}</dd>
                </template>
                <template v-if="change.data.operation === 'removeOption'">
                    <dt>{{ t('optionUses') }}</dt><dd>{{ assessment.uses }}</dd>
                </template>
                <template v-if="assessment.options && ['structure','deleteAttribute'].includes(change.data.operation)">
                    <dt>{{ t('options') }}</dt><dd>{{ assessment.options }}</dd>
                </template>
            </template>
            <template v-if="impact && category">
                <dt>{{ t('indirect') }}</dt><dd>{{ impact.indirect }}</dd>
                <dt>{{ t('descendants') }}</dt><dd>{{ impact.descendants }}</dd>
                <dt>{{ t('changed') }}</dt><dd>{{ impact.changed }}</dd>
                <template v-if="operation === 'delete'">
                    <dt>{{ t('attributesLinked') }}</dt><dd>{{ impact.attributes }}</dd>
                </template>
            </template>
            <dt>{{ t('visibleCount') }}</dt><dd>{{ summary.visible }}</dd>
            <dt>{{ t('lost') }}</dt><dd class="blocked">{{ summary.lost }}</dd>
            <dt>{{ t('gained') }}</dt><dd class="ready">{{ summary.gained }}</dd>
        </dl>
        <p v-else-if="!error" role="status">{{ t('loadingImpact') }}</p>
        <p v-if="assessment?.blocked" class="blocked">{{ assessment.blocked }}</p>
        <p v-else-if="assessment && change && ['deleteAttribute','removeOption'].includes(change.data.operation)" class="blocked">{{ t('deleteWarning') }}</p>
        <p v-if="impact && operation === 'delete'" class="blocked">{{ t(impact.deletable ? 'deleteWarning' : 'deleteBlocked') }}</p>
        <p v-if="impact && category && !impact.effective && ['move','activate'].includes(operation)" class="attention">{{ t('stillHidden') }}</p>
        <div class="dialog-actions">
            <button :disabled="busy" @click="close">{{ t('cancel') }}</button>
            <button v-if="change && assessment && !assessment.blocked" class="primary" :disabled="busy" @click="confirm">{{ t('confirm') }}</button>
            <template v-else-if="!change && impact && entry">
                <button v-if="operation !== 'delete' || impact.deletable" class="primary" :disabled="busy" @click="confirm">{{ t('confirm') }}</button>
                <button v-else-if="entry.active" class="primary" @click="open(entry, 'deactivate')">{{ t('deactivate') }}</button>
            </template>
        </div>
    </dialog>
</template>

<style scoped>
dialog { margin: auto; width: min(460px, 100% - 28px); padding: 20px; border: var(--line); background: var(--surface); color: var(--text); font-size: 14px; }
dialog::backdrop { background: #000b; }
header, .dialog-actions { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
header { border-bottom: var(--line); padding-bottom: 10px; }
h2 { font-size: 22px; }
p { margin-top: 12px; overflow-wrap: anywhere; }
dl { margin-block: 16px; display: grid; grid-template-columns: 1fr auto; background: var(--background); padding: 14px; gap: 9px; }
dd { text-align: right; font-weight: bold; }
.dialog-actions { justify-content: flex-end; margin-top: 18px; }
.dialog-actions button { min-height: 42px; padding-inline: 12px; }
.primary { margin: 0; padding-block: 8px; }
</style>
