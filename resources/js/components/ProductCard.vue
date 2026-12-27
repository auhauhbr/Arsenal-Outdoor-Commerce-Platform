<script setup lang="ts">
import { type Product } from '../gear'
import { useStoreText } from '../i18n'

const props = defineProps<{ item: Product, preview?: boolean }>()
defineEmits<{ view: [item: Product] }>()
const { t, price } = useStoreText()
</script>

<template>
    <article class="product">
        <div class="product-photo">
            <img :src="item.image" :alt="item.alt" width="362" height="362">
            <span v-if="item.saving" class="badge discount">−{{ item.saving }}%</span>
            <span v-else-if="item.fresh" class="badge">{{ t('new') }}</span>
        </div>
        <div class="product-info">
            <span class="brand">{{ item.brand }}</span>
            <h3>{{ item.name }}</h3>
            <p v-if="preview">{{ item.description }}</p>
            <div v-if="item.amount !== null && item.cents !== null" class="price">
                <strong>{{ price(item.amount) }}</strong>
                <del v-if="item.saving"><span class="sr-only">{{ t('original') }}</span>{{ price(item.cents) }}</del>
            </div>
            <button v-if="!preview" class="quick" :aria-label="t('view') + ' — ' + item.name" @click="$emit('view', item)">
                {{ t('view') }}
            </button>
        </div>
    </article>
</template>
