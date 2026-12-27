<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3'
import { ArrowDown, ArrowUp, Unlink } from '@lucide/vue'
import { computed, ref, useTemplateRef, watch } from 'vue'
import { flags, useAttributes, type Configuration, type Flag } from '../../attributes'
import { useStoreText } from '../../i18n'
import ImpactDialog from './ImpactDialog.vue'
import ProductAttributeField from './ProductAttributeField.vue'

const props = defineProps<{ category: number, config: Configuration, manage: boolean }>()
const { t } = useStoreText()
const { label, endpoint } = useAttributes()
const dialog = useTemplateRef('dialog')
const search = ref('')
const selected = ref('')
const settings = ref({ required: false, filterable: false, comparable: false })
const available = computed(() => props.config.available.filter(a =>
    [a.slug, ...Object.values(a.name)].some(text => text.toLowerCase().includes(search.value.toLowerCase()))
))
const choice = computed(() => available.value.find(a => String(a.id) === selected.value))
watch(() => props.config.linked.length, () => {
    search.value = ''
    selected.value = ''
    settings.value = { required: false, filterable: false, comparable: false }
})
function attach() {
    if (choice.value) dialog.value?.openAttribute(choice.value.id, [label(choice.value), ...flags.filter(key => settings.value[key]).map(t)].join(' · '), {
        operation: 'attach', category_id: props.category, ...settings.value,
    })
}
function configure(item: Configuration['linked'][number], key: Flag) {
    const enabled = !item.pivot[key]
    dialog.value?.openAttribute(item.id, label(item) + ' · ' + t(key) + ' → ' + t(enabled ? 'yes' : 'no'),
        { operation: 'configure', category_id: props.category, field: key, enabled })
}
function move(id: number, operation: 'up' | 'down') {
    router.patch(endpoint(id) + '/changes', { operation, category_id: props.category }, { preserveScroll: true })
}
</script>

<template>
    <section id="attributes" class="sheet">
        <h2>{{ t('attributeList') }} · {{ config.linked.length }}</h2>
        <form v-if="manage && config.available.length" class="padded stack" @submit.prevent="attach">
            <div class="line">
                <label>{{ t('searchDirectory') }}<input v-model.trim="search" type="search" @input="selected = ''"></label>
                <label>{{ t('attach') }}<select v-model="selected" name="attribute">
                    <option value="">{{ available.length ? t('choose') : t('emptyDirectory') }}</option>
                    <option v-for="a in available" :key="a.id" :value="String(a.id)">{{ label(a) }} · {{ a.slug }}</option>
                </select></label>
            </div>
            <div class="line">
                <label v-for="key in flags" :key="key" class="check"><input v-model="settings[key]" type="checkbox" :name="key">{{ t(key) }}</label>
                <button class="primary" :disabled="!choice">{{ t('attach') }}</button>
            </div>
        </form>
        <div v-if="config.linked.length" class="table-scroll" tabindex="0" role="region" :aria-label="t('attributeList')">
            <table>
                <thead><tr>
                    <th>{{ t('name') }}</th><th>{{ t('kind') }}</th><th>{{ t('products') }}</th>
                    <th v-for="key in flags" :key="key">{{ t(key) }}</th><th>{{ t('position') }}</th><th v-if="manage">{{ t('actions') }}</th>
                </tr></thead>
                <tbody><tr v-for="(a,i) in config.linked" :key="a.id">
                    <th scope="row" class="names"><Link :href="endpoint(a.id)">{{ label(a) }}</Link></th>
                    <td>{{ t(a.type) }} {{ a.unit }}</td><td>{{ a.values_count }}</td>
                    <td v-for="key in flags" :key="key">
                        <button v-if="manage" class="flag" :aria-label="t(key) + ' · ' + label(a)" :aria-pressed="a.pivot[key]" @click="configure(a,key)">
                            {{ t(a.pivot[key] ? 'yes' : 'no') }}
                        </button>
                        <span v-else>{{ t(a.pivot[key] ? 'yes' : 'no') }}</span>
                    </td>
                    <td>{{ a.pivot.position }}</td>
                    <td v-if="manage"><div class="record-actions">
                        <button class="icon" :disabled="!i" :aria-label="t('up') + ' · ' + label(a)" @click="move(a.id,'up')"><ArrowUp :size="16" /></button>
                        <button class="icon" :disabled="i === config.linked.length-1" :aria-label="t('down') + ' · ' + label(a)" @click="move(a.id,'down')"><ArrowDown :size="16" /></button>
                        <button class="icon blocked" :aria-label="t('detach') + ' · ' + label(a)"
                            @click="dialog?.openAttribute(a.id,label(a),{ operation:'detach', category_id: category })"><Unlink :size="16" /></button>
                    </div></td>
                </tr></tbody>
            </table>
        </div>
        <p v-else class="message">{{ t('emptyDirectory') }}</p>
        <ImpactDialog ref="dialog" />
    </section>
    <section v-if="config.linked.length" class="sheet">
        <h2>{{ t('productPreview') }}</h2>
        <p class="message">{{ t('previewHint') }} · * {{ t('required') }}</p>
        <div class="preview padded">
            <ProductAttributeField v-for="a in config.linked" :key="a.id + a.type" :item="a" :required="a.pivot.required" />
        </div>
    </section>
</template>

<style scoped>
.flag { border: var(--line); padding: 7px 12px; min-width: 54px; }
.flag[aria-pressed=true] { color: var(--ready); }
.preview { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(240px, 100%), 1fr)); gap: 16px; padding-top: 0; overflow-wrap: anywhere; }
</style>
