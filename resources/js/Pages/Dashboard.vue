<template>
  <AdminLayout title="Admin Dashboard">
    <div class="flex flex-col gap-4">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 bg-white p-4 rounded-xl">
        <div class="min-w-0">
          <h3 class="text-sm font-semibold text-ink-deep leading-tight">Restaurant analytics</h3>
          <p class="text-xs text-steel mt-1">Sales performance, order types, and best-selling menus.</p>
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto">
          <div class="flex-1 sm:flex-none sm:w-40">
            <SelectInput v-model="selectedMonth" :options="months" placeholder="Select Month" />
          </div>

          <div class="flex-1 sm:flex-none sm:w-auto">
            <SelectInput v-model="selectedYear" :options="years" placeholder="Select Year" />
          </div>

          <button @click="fetchStats"
            class="h-9 w-9 shrink-0 flex items-center justify-center bg-surface-soft hover:bg-surface-soft/60 rounded-lg text-steel hover:text-ink-deep cursor-pointer active:scale-95 transition-all"
            title="Reload">
            <ArrowPathIcon :class="['h-4 w-4 stroke-[1.5]', isLoading ? 'animate-spin text-ink-deep' : '']" />
          </button>
        </div>
      </div>

      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white p-4 rounded-xl flex flex-col gap-4">
          <div class="flex items-center gap-2">
            <div class="h-7 w-7 rounded-lg bg-ink-deep/5 text-ink-deep flex items-center justify-center shrink-0">
              <BanknotesIcon class="h-4 w-4 stroke-[1.5]" />
            </div>
            <span class="text-xs font-medium text-steel truncate">Total revenue</span>
          </div>
          <h2 class="text-lg font-semibold text-ink-deep tabular-nums truncate">
            {{ formatRupiah(statsData.summary.total_revenue) }}
          </h2>
          <span
            class="text-[11px] text-steel bg-surface-soft px-2 h-6 rounded-md self-start font-medium flex items-center">
            Gross sales
          </span>
        </div>

        <div class="bg-white p-4 rounded-xl flex flex-col gap-4">
          <div class="flex items-center gap-2">
            <div class="h-7 w-7 rounded-lg bg-success-bg/10 text-success-bg flex items-center justify-center shrink-0">
              <ArrowTrendingUpIcon class="h-4 w-4 stroke-[1.5]" />
            </div>
            <span class="text-xs font-medium text-steel truncate">Estimated net profit</span>
          </div>
          <h2 class="text-lg font-semibold text-success-bg tabular-nums truncate">
            {{ formatRupiah(statsData.summary.estimated_profit) }}
          </h2>
          <span
            class="text-[11px] text-success-bg bg-success-bg/10 px-2 h-6 rounded-md self-start font-medium flex items-center">
            Margin est. 70%
          </span>
        </div>

        <div class="bg-white p-4 rounded-xl flex flex-col gap-4">
          <div class="flex items-center gap-2">
            <div
              class="h-7 w-7 rounded-lg bg-attention-bg/10 text-attention-bg flex items-center justify-center shrink-0">
              <ShoppingBagIcon class="h-4 w-4 stroke-[1.5]" />
            </div>
            <span class="text-xs font-medium text-steel truncate">Total transactions</span>
          </div>
          <h2 class="text-lg font-semibold text-ink-deep tabular-nums">
            {{ statsData.summary.total_transactions }}
          </h2>
          <span
            class="text-[11px] text-steel bg-surface-soft px-2 h-6 rounded-md self-start font-medium flex items-center truncate max-w-full">
            Avg {{ formatRupiah(statsData.summary.avg_order_value) }} / order
          </span>
        </div>

        <div class="bg-white p-4 rounded-xl flex flex-col gap-4">
          <div class="flex items-center gap-2">
            <div
              class="h-7 w-7 rounded-lg bg-critical-bg/10 text-critical-bg flex items-center justify-center shrink-0">
              <CircleStackIcon class="h-4 w-4 stroke-[1.5]" />
            </div>
            <span class="text-xs font-medium text-steel truncate">Items sold</span>
          </div>
          <h2 class="text-lg font-semibold text-ink-deep tabular-nums">
            {{ statsData.summary.total_items_sold }}
          </h2>
          <span
            class="text-[11px] text-steel bg-surface-soft px-2 h-6 rounded-md self-start font-medium flex items-center">
            Total F&amp;B units
          </span>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 bg-white p-4 rounded-xl flex flex-col">
          <div class="flex items-center gap-2 mb-4">
            <div class="h-7 w-7 rounded-lg bg-surface-soft text-steel flex items-center justify-center shrink-0">
              <ChartBarIcon class="h-4 w-4 stroke-[1.5]" />
            </div>
            <div class="min-w-0 leading-tight">
              <h4 class="text-[13px] font-semibold text-ink-deep">Revenue trend</h4>
              <p class="text-[11px] text-steel mt-0.5">Total sales turnover for the selected period.</p>
            </div>
          </div>

          <div v-if="isLoading"
            class="h-72 w-full bg-surface-soft/70 rounded-xl animate-pulse flex items-center justify-center text-stone text-xs font-medium">
            Loading trend chart...
          </div>

          <div v-else-if="statsData.trend.length === 0"
            class="h-72 w-full flex flex-col items-center justify-center text-center text-stone gap-2">
            <ChartBarIcon class="h-8 w-8 text-stone/50 stroke-[1.5]" />
            <span class="text-xs font-medium">No trend data for this period</span>
          </div>

          <div v-else class="flex-grow min-h-[300px] relative w-full">
            <canvas ref="chartCanvas"></canvas>
          </div>
        </div>

        <div class="bg-white p-4 rounded-xl flex flex-col gap-5">
          <div class="flex items-center gap-2">
            <div class="h-7 w-7 rounded-lg bg-surface-soft text-steel flex items-center justify-center shrink-0">
              <ChartPieIcon class="h-4 w-4 stroke-[1.5]" />
            </div>
            <div class="min-w-0 leading-tight">
              <h4 class="text-[13px] font-semibold text-ink-deep">Segmentation</h4>
              <p class="text-[11px] text-steel mt-0.5">Payment, order type, and order method.</p>
            </div>
          </div>

          <div v-if="isLoading" class="flex-1 flex flex-col gap-5 animate-pulse">
            <div v-for="n in 3" :key="n" class="flex flex-col gap-2">
              <div class="h-3 bg-surface-soft w-1/3 rounded"></div>
              <div class="h-2 bg-surface-soft w-full rounded-full"></div>
              <div class="h-8 bg-surface-soft/70 w-full rounded-lg"></div>
            </div>
          </div>

          <div v-else class="flex-1 flex flex-col gap-3 justify-between">
            <div class="p-3 rounded-xl bg-surface-soft/70 flex flex-col gap-2.5">
              <div class="flex items-center gap-1.5 text-xs font-medium text-ink-deep">
                <CreditCardIcon class="h-3.5 w-3.5 text-steel stroke-[1.5]" />
                <span>Payment methods</span>
              </div>
              <div class="h-2 w-full bg-white rounded-full overflow-hidden flex">
                <div class="h-full bg-ink-deep transition-all duration-500"
                  :style="{ width: paymentPercent.qris + '%' }" title="QRIS"></div>
                <div class="h-full bg-success-bg transition-all duration-500"
                  :style="{ width: paymentPercent.cash + '%' }" title="Cash"></div>
              </div>
              <div class="grid grid-cols-2 gap-2">
                <div class="flex flex-col gap-0.5 min-w-0">
                  <span class="flex items-center gap-1.5 text-[11px] font-medium text-ink-deep">
                    <span class="h-1.5 w-1.5 rounded-full bg-ink-deep shrink-0"></span>
                    QRIS {{ paymentPercent.qris }}%
                  </span>
                  <span class="text-[11px] text-steel truncate tabular-nums">
                    {{ formatRupiah(statsData.breakdown.payment.qris.amount) }} ({{
                      statsData.breakdown.payment.qris.count }}x)
                  </span>
                </div>
                <div class="flex flex-col gap-0.5 min-w-0">
                  <span class="flex items-center gap-1.5 text-[11px] font-medium text-ink-deep">
                    <span class="h-1.5 w-1.5 rounded-full bg-success-bg shrink-0"></span>
                    Cash {{ paymentPercent.cash }}%
                  </span>
                  <span class="text-[11px] text-steel truncate tabular-nums">
                    {{ formatRupiah(statsData.breakdown.payment.cash.amount) }} ({{
                      statsData.breakdown.payment.cash.count }}x)
                  </span>
                </div>
              </div>
            </div>

            <div class="p-3 rounded-xl bg-surface-soft/70 flex flex-col gap-2.5">
              <div class="flex items-center gap-1.5 text-xs font-medium text-ink-deep">
                <TableCellsIcon class="h-3.5 w-3.5 text-steel stroke-[1.5]" />
                <span>Order types</span>
              </div>
              <div class="h-2 w-full bg-white rounded-full overflow-hidden flex">
                <div class="h-full bg-ink-deep transition-all duration-500"
                  :style="{ width: typePercent.dine_in + '%' }" title="Dine In"></div>
                <div class="h-full bg-attention-bg transition-all duration-500"
                  :style="{ width: typePercent.takeaway + '%' }" title="Takeaway"></div>
              </div>
              <div class="grid grid-cols-2 gap-2">
                <div class="flex flex-col gap-0.5 min-w-0">
                  <span class="flex items-center gap-1.5 text-[11px] font-medium text-ink-deep">
                    <span class="h-1.5 w-1.5 rounded-full bg-ink-deep shrink-0"></span>
                    Dine in {{ typePercent.dine_in }}%
                  </span>
                  <span class="text-[11px] text-steel truncate tabular-nums">
                    {{ formatRupiah(statsData.breakdown.type.dine_in.amount) }} ({{
                      statsData.breakdown.type.dine_in.count }}x)
                  </span>
                </div>
                <div class="flex flex-col gap-0.5 min-w-0">
                  <span class="flex items-center gap-1.5 text-[11px] font-medium text-ink-deep">
                    <span class="h-1.5 w-1.5 rounded-full bg-attention-bg shrink-0"></span>
                    Takeaway {{ typePercent.takeaway }}%
                  </span>
                  <span class="text-[11px] text-steel truncate tabular-nums">
                    {{ formatRupiah(statsData.breakdown.type.takeaway.amount) }} ({{
                      statsData.breakdown.type.takeaway.count }}x)
                  </span>
                </div>
              </div>
            </div>

            <div class="p-3 rounded-xl bg-surface-soft/70 flex flex-col gap-2.5">
              <div class="flex items-center gap-1.5 text-xs font-medium text-ink-deep">
                <ComputerDesktopIcon class="h-3.5 w-3.5 text-steel stroke-[1.5]" />
                <span>Order methods</span>
              </div>
              <div class="h-2 w-full bg-white rounded-full overflow-hidden flex">
                <div class="h-full bg-ink-deep transition-all duration-500"
                  :style="{ width: methodPercent.cashier + '%' }" title="Cashier"></div>
                <div class="h-full bg-critical-bg transition-all duration-500"
                  :style="{ width: methodPercent.self_order + '%' }" title="Self Order"></div>
              </div>
              <div class="grid grid-cols-2 gap-2">
                <div class="flex flex-col gap-0.5 min-w-0">
                  <span class="flex items-center gap-1.5 text-[11px] font-medium text-ink-deep">
                    <span class="h-1.5 w-1.5 rounded-full bg-ink-deep shrink-0"></span>
                    Cashier {{ methodPercent.cashier }}%
                  </span>
                  <span class="text-[11px] text-steel truncate tabular-nums">
                    {{ statsData.breakdown.method.cashier }} orders
                  </span>
                </div>
                <div class="flex flex-col gap-0.5 min-w-0">
                  <span class="flex items-center gap-1.5 text-[11px] font-medium text-ink-deep">
                    <span class="h-1.5 w-1.5 rounded-full bg-critical-bg shrink-0"></span>
                    Self order {{ methodPercent.self_order }}%
                  </span>
                  <span class="text-[11px] text-steel truncate tabular-nums">
                    {{ statsData.breakdown.method.self_order }} orders
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="bg-white p-4 rounded-xl flex flex-col">
        <div class="flex items-center gap-2 mb-3">
          <div class="h-7 w-7 rounded-lg bg-surface-soft text-steel flex items-center justify-center shrink-0">
            <TrophyIcon class="h-4 w-4 stroke-[1.5]" />
          </div>
          <div class="min-w-0 leading-tight">
            <h4 class="text-[13px] font-semibold text-ink-deep">Best sellers</h4>
            <p class="text-[11px] text-steel mt-0.5">Top 5 items with the highest sales volume.</p>
          </div>
        </div>

        <div v-if="isLoading" class="flex flex-col gap-2 animate-pulse">
          <div v-for="n in 3" :key="n" class="h-12 bg-surface-soft rounded-lg"></div>
        </div>

        <div v-else-if="statsData.top_products.length === 0"
          class="py-10 flex flex-col items-center text-center text-stone gap-2">
          <InboxIcon class="h-8 w-8 text-stone/50 stroke-[1.5]" />
          <span class="text-xs font-medium">No sales data for this period</span>
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left border-separate border-spacing-y-1">
            <thead>
              <tr class="text-stone text-[11px] font-medium">
                <th class="py-2 px-3 font-medium">Menu</th>
                <th class="py-2 px-3 text-center font-medium">Quantity sold</th>
                <th class="py-2 px-3 text-right font-medium">Total revenue</th>
              </tr>
            </thead>
            <tbody class="text-xs text-charcoal">
              <tr v-for="(p, idx) in statsData.top_products" :key="p.id"
                class="bg-surface-soft/70 hover:bg-surface-soft transition-colors">
                <td class="py-2.5 px-3 rounded-l-lg">
                  <div class="flex items-center gap-3">
                    <span
                      class="h-6 w-6 rounded-md text-[11px] font-semibold flex items-center justify-center select-none shrink-0 tabular-nums"
                      :class="idx === 0 ? 'bg-ink-deep text-white' : 'bg-white text-steel'">
                      {{ idx + 1 }}
                    </span>

                    <div class="h-8 w-8 bg-white rounded-lg flex items-center justify-center overflow-hidden shrink-0">
                      <img v-if="p.image" :src="p.image" :alt="p.name" loading="lazy"
                        class="h-full w-full object-cover" />
                      <span v-else class="text-stone/60 uppercase text-[10px] font-semibold select-none">
                        {{ p.name.substring(0, 2) }}
                      </span>
                    </div>

                    <span class="font-medium text-ink-deep truncate max-w-[200px]">{{ p.name }}</span>
                  </div>
                </td>
                <td class="py-2.5 px-3 text-center text-ink-deep font-medium tabular-nums">
                  {{ p.qty_sold }} units
                </td>
                <td class="py-2.5 px-3 text-right text-ink-deep font-semibold tabular-nums rounded-r-lg">
                  {{ formatRupiah(p.total_revenue) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted, onUnmounted, computed, watch, nextTick } from 'vue';
import { router } from '@inertiajs/vue3';
import { Chart } from 'chart.js/auto';
import AdminLayout from '../Layouts/AdminLayout.vue';
import { useCurrency } from '../Composables/useCurrency';
import {
  BanknotesIcon,
  ArrowTrendingUpIcon,
  ShoppingBagIcon,
  CircleStackIcon,
  ArrowPathIcon,
  ChartBarIcon,
  ChartPieIcon,
  CreditCardIcon,
  TableCellsIcon,
  ComputerDesktopIcon,
  TrophyIcon,
  InboxIcon,
} from '@heroicons/vue/24/outline';
import SelectInput from '../Components/SelectInput.vue';

const props = defineProps({
  statsData: {
    type: Object,
    required: true
  },
  year: {
    type: Number,
    required: true
  },
  month: {
    type: [String, Number],
    required: true
  }
});

const { formatRupiah } = useCurrency();

const selectedYear = ref(props.year);
const selectedMonth = ref(props.month);
const isLoading = ref(false);

const statsData = computed(() => props.statsData);

// Dynamic year range
const currentYear = new Date().getFullYear();
const years = [
  { value: currentYear, label: 'Year ' + currentYear },
  { value: currentYear - 1, label: 'Year ' + (currentYear - 1) },
  { value: currentYear - 2, label: 'Year ' + (currentYear - 2) }
];

const months = [
  { value: 'all', label: 'All Months' },
  { value: 1, label: 'January' },
  { value: 2, label: 'February' },
  { value: 3, label: 'March' },
  { value: 4, label: 'April' },
  { value: 5, label: 'May' },
  { value: 6, label: 'June' },
  { value: 7, label: 'July' },
  { value: 8, label: 'August' },
  { value: 9, label: 'September' },
  { value: 10, label: 'October' },
  { value: 11, label: 'November' },
  { value: 12, label: 'December' }
];

const fetchStats = () => {
  isLoading.value = true;
  router.reload({
    only: ['statsData'],
    onFinish: () => {
      isLoading.value = false;
    }
  });
};

onMounted(() => {
  isLoading.value = false;
});

watch([selectedYear, selectedMonth], () => {
  isLoading.value = true;
  router.get('/admin/dashboard', {
    year: selectedYear.value,
    month: selectedMonth.value
  }, {
    preserveState: true,
    preserveScroll: true,
    only: ['statsData', 'year', 'month'],
    onFinish: () => {
      isLoading.value = false;
    }
  });
});

// Percentages Calculations
const paymentPercent = computed(() => {
  const cash = statsData.value.breakdown.payment.cash.amount || 0;
  const qris = statsData.value.breakdown.payment.qris.amount || 0;
  const total = cash + qris;
  if (total === 0) return { cash: 0, qris: 0 };
  const qrisPercent = Math.round((qris / total) * 100);
  return {
    qris: qrisPercent,
    cash: 100 - qrisPercent
  };
});

const typePercent = computed(() => {
  const dineIn = statsData.value.breakdown.type.dine_in.amount || 0;
  const takeaway = statsData.value.breakdown.type.takeaway.amount || 0;
  const total = dineIn + takeaway;
  if (total === 0) return { dine_in: 0, takeaway: 0 };
  const dineInPercent = Math.round((dineIn / total) * 100);
  return {
    dine_in: dineInPercent,
    takeaway: 100 - dineInPercent
  };
});

const methodPercent = computed(() => {
  const cashier = statsData.value.breakdown.method.cashier || 0;
  const selfOrder = statsData.value.breakdown.method.self_order || 0;
  const total = cashier + selfOrder;
  if (total === 0) return { cashier: 0, self_order: 0 };
  const cashierPercent = Math.round((cashier / total) * 100);
  return {
    cashier: cashierPercent,
    self_order: 100 - cashierPercent
  };
});

// Chart.js references and renderer
const chartCanvas = ref(null);
let chartInstance = null;

const renderChart = () => {
  if (!chartCanvas.value) return;

  const ctx = chartCanvas.value.getContext('2d');

  if (chartInstance) {
    chartInstance.destroy();
  }

  const labels = statsData.value.trend.map(t => t.label);
  const data = statsData.value.trend.map(t => t.value);

  chartInstance = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [{
        label: 'Revenue',
        data: data,
        backgroundColor: '#0a1317', // ink-deep color for elegance
        hoverBackgroundColor: '#1c1e21', // ink color
        borderRadius: 6,
        borderSkipped: false,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      animation: {
        duration: 1200,
        easing: 'easeOutQuart'
      },
      plugins: {
        legend: {
          display: false
        },
        tooltip: {
          backgroundColor: '#0a1317', // ink-deep
          titleFont: {
            family: 'Plus Jakarta Sans, sans-serif',
            size: 11,
            weight: 'bold'
          },
          bodyFont: {
            family: 'Plus Jakarta Sans, sans-serif',
            size: 12,
            weight: 'bold'
          },
          padding: 10,
          cornerRadius: 8,
          displayColors: false,
          callbacks: {
            label: function (context) {
              return formatRupiah(context.raw);
            },
            title: function (context) {
              const label = context[0].label;
              return (selectedMonth.value === 'all' ? 'Month: ' : 'Date: ') + label;
            }
          }
        }
      },
      scales: {
        x: {
          grid: {
            display: false
          },
          ticks: {
            font: {
              family: 'Plus Jakarta Sans, sans-serif',
              size: 9,
              weight: 'bold'
            },
            color: '#8595a4' // stone
          }
        },
        y: {
          grid: {
            color: '#dee3e9', // hairline-soft
            drawBorder: false
          },
          ticks: {
            font: {
              family: 'Plus Jakarta Sans, sans-serif',
              size: 9,
              weight: 'bold'
            },
            color: '#8595a4', // stone
            callback: function (value) {
              if (value >= 1000000) {
                return 'Rp ' + (value / 1000000).toFixed(1) + 'M';
              } else if (value >= 1000) {
                return 'Rp ' + (value / 1000).toFixed(0) + 'K';
              }
              return 'Rp ' + value;
            }
          }
        }
      }
    }
  });
};

watch(isLoading, async (newVal) => {
  if (!newVal) {
    await nextTick();
    renderChart();
  }
}, { immediate: true });

onUnmounted(() => {
  if (chartInstance) {
    chartInstance.destroy();
  }
});
</script>

<style scoped>
/* Scrollbar removal helper for custom chart bars row on mobile */
.no-scrollbar::-webkit-scrollbar {
  display: none;
}

.no-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
</style>
