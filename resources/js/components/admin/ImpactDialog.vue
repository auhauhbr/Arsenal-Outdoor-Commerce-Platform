<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { X } from '@lucide/vue'
import { ref, useTemplateRef } from 'vue'
import { useDirectory, type Entry, type Impact, type Operation } from '../../directory'
import { useStoreText } from '../../i18n'

const emit = defineEmits<{ move: [token: string] }>()
const { base, category, url } = useDirectory()
const { t } = useStoreText()
const dialog = useTemplateRef('dialog')
const entry = ref<Entry>()
const operation = ref<Operation>('delete')
const impact = ref<Impact>()
const error = ref('')
const busy = ref(false)
const nextParent = ref<number | null>(null)
const parentLabel = ref('')
let sequence = 0

async function open(item: Entry, action: Operation, parent: number | null = null, label = '', warning = '') {
    const visit = ++sequence
    entry.value = item
    operation.value = action
    nextParent.value = parent
    parentLabel.value = label
    impact.value = undefined
    error.value = warning
    busy.value = false
    dialog.value?.showModal()
    const params = new URLSearchParams({ operation: action })
    if (action === 'move') params.set('parent_id', parent?.toString() ?? '')
    try {
        const response = await fetch(base.value + '/' + item.id + '/impact?' + params, {
            headers: { Accept: 'application/json' }, cache: 'no-store',
        })
        const data = await response.json()
        if (visit !== sequence) return
        if (!response.ok) error.value = data.errors?.parent_id?.[0] ?? t('failedImpact')
        else impact.value = data
    } catch {
        if (visit === sequence) error.value = t('failedImpact')
    }
}

function refresh(message: string) {
    if (entry.value) open(entry.value, operation.value, nextParent.value, parentLabel.value, message)
}

function close() {
    busy.value = false
    dialog.value?.close()
}

function confirm() {
    if (busy.value || !entry.value || !impact.value) return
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
defineExpose({ open, refresh, close })
</script>

<template>
    <dialog ref="dialog" aria-labelledby="impact-title" @cancel="busy && $event.preventDefault()">
        <header>
            <h2 id="impact-title">{{ t('previewImpact') }}</h2>
            <button class="icon" :disabled="busy" :aria-label="t('close')" @click="close"><X :size="18" /></button>
        </header>
        <p><strong>{{ t(operation) }}</strong> · {{ entry?.label }}</p>
        <p v-if="operation === 'move'">{{ t('parent') }} · {{ parentLabel }}</p>
        <p v-if="error" role="alert" class="attention">{{ error }}</p>
        <template v-if="impact">
            <dl>
                <dt>{{ t('direct') }}</dt><dd>{{ impact.direct }}</dd>
                <template v-if="category">
                    <dt>{{ t('indirect') }}</dt><dd>{{ impact.indirect }}</dd>
                    <dt>{{ t('descendants') }}</dt><dd>{{ impact.descendants }}</dd>
                    <dt>{{ t('changed') }}</dt><dd>{{ impact.changed }}</dd>
                    <template v-if="operation === 'delete'">
                        <dt>{{ t('attributesLinked') }}</dt><dd>{{ impact.attributes }}</dd>
                    </template>
                </template>
                <dt>{{ t('visibleCount') }}</dt><dd>{{ impact.visible }}</dd>
                <dt>{{ t('lost') }}</dt><dd class="blocked">{{ impact.lost }}</dd>
                <dt>{{ t('gained') }}</dt><dd class="ready">{{ impact.gained }}</dd>
            </dl>
            <p v-if="operation === 'delete'" class="blocked">{{ t(impact.deletable ? 'deleteWarning' : 'deleteBlocked') }}</p>
            <p v-if="category && !impact.effective && ['move','activate'].includes(operation)" class="attention">{{ t('stillHidden') }}</p>
        </template>
        <p v-else-if="!error" role="status">{{ t('loadingImpact') }}</p>
        <div class="dialog-actions">
            <button :disabled="busy" @click="close">{{ t('cancel') }}</button>
            <template v-if="impact && entry">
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
