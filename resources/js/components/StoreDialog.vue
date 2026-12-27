<script setup lang="ts">
import { ChevronRight, X } from '@lucide/vue'
import { computed, nextTick, ref, useTemplateRef } from 'vue'
import { useStore, type DialogPanel, type Panel } from '../gear'
import { useStoreText } from '../i18n'
import ProductCard from './ProductCard.vue'

const emit = defineEmits<{ navigate: [panel: Panel] }>()
const page = useStore()
const links = ['catalog', 'sale', 'help', 'about'] as const
const { t } = useStoreText()
const panel = ref<DialogPanel>('departments')
const dialog = useTemplateRef('dialog')
const title = computed(() => t(typeof panel.value === 'string' ? panel.value : 'view'))
const notices = { account: 'staffOnly', cart: 'empty', help: 'instructions', about: 'story' } as const
const notice = computed(() => {
    const id = panel.value
    return typeof id === 'string' && id in notices ? notices[id as keyof typeof notices] : null
})

function navigate(panel: Panel) {
    dialog.value?.close()
    emit('navigate', panel)
}

async function open(id: DialogPanel) {
    panel.value = id
    await nextTick()
    const el = dialog.value!
    el.showModal()
    el.scrollTop = 0
    el.querySelector('button')?.focus()
}
defineExpose({ open })
</script>

<template>
    <dialog ref="dialog" aria-labelledby="dialog-heading" class="compact">
        <div class="dialog-header flex items-center justify-between gap-2">
            <h2 id="dialog-heading">{{ title }}</h2>
            <button class="icon" :aria-label="t('close')" @click="dialog?.close()"><X /></button>
        </div>
        <div v-if="panel === 'departments'" class="menu-list">
            <button v-for="item in page.props.departments" :key="item.slug" @click="navigate(item)">
                {{ item.name }} <ChevronRight :size="18" />
            </button>
            <button v-for="id in links" :key="id" @click="navigate(id)">
                {{ t(id) }} <ChevronRight :size="18" />
            </button>
        </div>
        <div v-else class="dialog-body">
            <p v-if="notice">{{ t(notice) }}</p>
            <ProductCard v-else-if="typeof panel === 'object'" :item="panel" preview />
            <p class="note">{{ t('demo') }}</p>
        </div>
    </dialog>
</template>
