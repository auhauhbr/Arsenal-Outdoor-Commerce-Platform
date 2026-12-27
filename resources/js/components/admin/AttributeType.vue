<script setup lang="ts">
import { kinds, type Kind } from '../../attributes'
import { useStoreText } from '../../i18n'
const { t } = useStoreText()
const kind = defineModel<Kind>('kind', { required: true })
const unit = defineModel<string>('unit', { required: true })
defineProps<{ creating?: boolean }>()
</script>

<template>
    <div class="line">
        <label>{{ t('kind') }}
            <select v-model="kind" name="type"><option v-for="k in kinds" :key="k" :value="k">{{ t(k) }}</option></select>
        </label>
        <label v-if="kind === 'number'">{{ t('unit') }}
            <input v-model.trim="unit" name="unit" maxlength="20">
        </label>
    </div>
    <small v-if="kind === 'number'">{{ t('decimalHint') }}</small>
    <small v-else-if="kind === 'text'">{{ t('textHint') }}</small>
    <small v-else-if="kind === 'select' && creating">{{ t('selectHint') }}</small>
</template>
