<script setup lang="ts">
import { ArrowUp } from '@lucide/vue'
import { useStore, type Panel } from '../gear'
import { useStoreText } from '../i18n'
import Wordmark from './Wordmark.vue'

defineEmits<{ open: [panel: Panel] }>()
const { t } = useStoreText()
const page = useStore()
const links = ['about', 'help', 'account', 'cart'] as const
</script>

<template>
    <footer>
        <div class="wrap">
            <div class="footer-columns">
                <Wordmark />
                <div>
                    <h2>{{ t('departments') }}</h2>
                    <div class="grid grid-cols-2 gap-x-5">
                        <button v-for="item in page.props.departments" :key="item.slug" @click="$emit('open', item)">{{ item.name }}</button>
                    </div>
                </div>
                <div>
                    <h2>{{ t('support') }}</h2>
                    <button v-for="id in links" :key="id" @click="$emit('open', id)">{{ t(id) }}</button>
                </div>
                <a href="#top" class="flex gap-2 items-center">{{ t('back') }}<ArrowUp :size="16" /></a>
            </div>
            <div class="fine-print flex justify-between gap-3 flex-wrap">
                <span>© {{ new Date().getFullYear() }} {{ t('store') }}</span>
                <span>{{ t('demo') }}</span>
            </div>
        </div>
    </footer>
</template>
