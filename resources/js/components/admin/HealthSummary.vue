<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ArrowUpRight, EyeOff } from '@lucide/vue'
import { qualities, useAdmin, type Health } from '../../admin'
import { useStoreText } from '../../i18n'

defineProps<{ health: Health, compact?: boolean }>()
const { number, healthUrl } = useAdmin()
const { t } = useStoreText()
const problems = ['image', 'translation', 'attributes'] as const
</script>

<template>
    <div class="health-summary">
        <div class="metrics" :class="{ compact }">
            <Link v-for="quality in qualities" :key="quality" :href="healthUrl({ quality })">
                <span>{{ t(quality) }}</span><strong :class="quality">{{ number.format(health[quality]) }}</strong>
            </Link>
            <template v-if="!compact">
                <Link v-for="issue in problems" :key="issue" :href="healthUrl({ issue })">
                    <span>{{ t(issue) }}</span><strong>{{ number.format(health[issue]) }}</strong>
                </Link>
            </template>
        </div>
        <Link v-if="health.hidden" class="warning" :href="healthUrl({ issue: 'hidden' })">
            <EyeOff :size="16" /> {{ t('hidden') }} <strong>{{ number.format(health.hidden) }}</strong><ArrowUpRight :size="16" />
        </Link>
        <p v-else-if="!health.attention && !health.blocked" class="message">{{ t(health.ready ? 'noIssues' : 'noProducts') }}</p>
    </div>
</template>

<style scoped>
.metrics { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 1px; background: var(--border); }
.metrics.compact { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.metrics a { display: flex; flex-direction: column; align-items: flex-start; justify-content: space-between; gap: 8px; padding: 14px 16px; background: var(--surface); font-size: 14px; }
.metrics a:hover { color: var(--action); background: var(--hover); }
.metrics strong { font: 600 26px/1.1 var(--display); }
.warning { display: flex; align-items: center; gap: 10px; color: var(--attention); font-size: 14px; border-top: var(--line); padding: 10px 16px; }
.warning:hover { background: var(--hover); }
.warning svg { flex-shrink: 0; }
.message { padding: 10px 16px; border-top: var(--line); }
@media (max-width: 1200px) { .metrics { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 600px) {
    .metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .metrics a { padding: 12px; font-size: 13px; }
}
</style>
