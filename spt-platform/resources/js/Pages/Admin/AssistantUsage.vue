<!-- resources/js/Pages/Admin/AssistantUsage.vue: how much of the Gemini lesson
     assistant is being used. Counts come from this app only; Google's own
     billing page is the real figure. -->
<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Coins, Gauge, MessageSquare, TriangleAlert } from 'lucide-vue-next';

const props = defineProps({ usage: Object });

const n = (value) => Number(value).toLocaleString();
const usd = (value) => (value === null ? null : `$${value < 1 ? value.toFixed(4) : value.toFixed(2)}`);

const isFree = computed(() => props.usage.settings.tier === 'free');
const limit = computed(() => props.usage.settings.dailyLimit);
const percent = computed(() => (limit.value ? Math.min(100, Math.round((props.usage.today.questions / limit.value) * 100)) : null));
const monthTokens = computed(() => props.usage.month.promptTokens + props.usage.month.outputTokens);
const busiest = computed(() => Math.max(1, ...props.usage.days.map((d) => d.questions)));
const costValue = computed(() => (isFree.value ? 'Free' : usd(props.usage.monthCost) ?? 'Prices not set'));
const costHint = computed(() => {
    const ifPaid = usd(props.usage.monthCostIfPaid);
    if (isFree.value) return ifPaid ? `Would be about ${ifPaid} at paid prices` : 'Set token prices to see a paid estimate';
    return 'Estimate from tokens used';
});
</script>

<template>
    <Head title="AI assistant" />
    <AdminLayout>
        <PageHeader title="AI assistant"
            description="Use of the Gemini lesson assistant. These figures count only the questions sent through this platform, so treat them as estimates." />

        <section aria-labelledby="today-heading">
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <h2 id="today-heading" class="section-title">Today</h2>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                    :class="isFree ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-800'">
                    {{ isFree ? 'Free tier' : 'Paid tier' }}
                </span>
                <span class="text-xs text-slate-500">Model: {{ usage.settings.model }}</span>
            </div>

            <div class="card p-4 sm:p-5">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <p class="text-[28px] font-semibold tabular-nums text-navy-900">
                        {{ n(usage.today.questions) }}<span v-if="limit" class="text-lg font-medium text-slate-500"> of {{ n(limit) }} requests</span>
                        <span v-else class="text-lg font-medium text-slate-500"> requests</span>
                    </p>
                    <p class="text-sm text-slate-600">Daily limit resets at {{ usage.resetsAt }} (Philippine time)</p>
                </div>
                <div v-if="limit" class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-100"
                    role="progressbar" :aria-valuenow="percent" aria-valuemin="0" aria-valuemax="100" aria-label="Share of today's request limit used">
                    <div class="h-full rounded-full" :class="percent >= 90 ? 'bg-red-500' : percent >= 70 ? 'bg-amber-500' : 'bg-blue-600'" :style="{ width: percent + '%' }"></div>
                </div>
                <p v-else class="mt-2 text-sm text-slate-600">
                    Add <code>GEMINI_DAILY_LIMIT</code> (from aistudio.google.com/rate-limit) to show how much of today's limit is left.
                </p>
                <p v-if="percent >= 90" class="mt-2 text-sm font-medium text-red-700">Almost at the daily limit. Trainees will see "unavailable" once it runs out.</p>
            </div>
        </section>

        <section aria-labelledby="month-heading">
            <h2 id="month-heading" class="section-title mb-3">{{ usage.monthLabel }}</h2>
            <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                <StatCard label="Questions" :value="n(usage.month.questions)" :icon="MessageSquare" tone="blue"
                    :hint="`${n(usage.month.answered)} answered, ${n(usage.month.rejected)} out of scope`" />
                <StatCard label="Tokens used" :value="n(monthTokens)" :icon="Gauge" tone="purple"
                    :hint="`${n(usage.month.promptTokens)} in, ${n(usage.month.outputTokens)} out`" />
                <StatCard label="Estimated cost" :value="costValue" :icon="Coins" tone="green" :hint="costHint" />
                <StatCard label="Problems" :value="n(usage.month.failed)" :icon="TriangleAlert" :tone="usage.month.limitHits ? 'red' : 'amber'"
                    :hint="`${n(usage.month.limitHits)} times Google's limit was hit`" />
            </div>
        </section>

        <section aria-labelledby="days-heading">
            <h2 id="days-heading" class="section-title mb-3">Last 14 days</h2>
            <div class="card overflow-x-auto">
                <table class="data-table w-full text-sm">
                    <thead>
                        <tr>
                            <th scope="col" class="text-left">Day</th>
                            <th scope="col" class="text-left">Requests</th>
                            <th scope="col" class="text-right">Tokens</th>
                            <th scope="col" class="text-right">Out of scope</th>
                            <th scope="col" class="text-right">Failed</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="day in [...usage.days].reverse()" :key="day.date">
                            <td class="whitespace-nowrap">{{ day.label }}</td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <span class="w-8 tabular-nums">{{ day.questions }}</span>
                                    <span class="h-2 rounded-full bg-blue-600" :style="{ width: (day.questions / busiest) * 120 + 'px' }" aria-hidden="true"></span>
                                </div>
                            </td>
                            <td class="text-right tabular-nums">{{ n(day.tokens) }}</td>
                            <td class="text-right tabular-nums">{{ day.rejected }}</td>
                            <td class="text-right tabular-nums">{{ day.failed }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section aria-labelledby="notes-heading" class="card p-4 text-sm text-slate-600 sm:p-5">
            <h2 id="notes-heading" class="section-title mb-2">About these figures</h2>
            <ul class="list-disc space-y-1 pl-5">
                <li>Only counts, never what trainees typed, are stored.</li>
                <li>Cost is tokens times the prices set in the server settings. Google's billing page has the actual charge.</li>
                <li>The count also includes any questions asked with this same key outside the platform, which this page can't see. Use a key dedicated to this platform.</li>
                <li>Change the tier, daily limit and prices in the server settings (<code>GEMINI_TIER</code>, <code>GEMINI_DAILY_LIMIT</code>, <code>GEMINI_PRICE_INPUT</code>, <code>GEMINI_PRICE_OUTPUT</code>), then redeploy.</li>
            </ul>
        </section>
    </AdminLayout>
</template>
