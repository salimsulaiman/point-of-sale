<template>
  <AdminLayout title="Admin Dashboard">
    <div class="flex flex-col gap-6">
      
      <!-- HEADER FILTER SECTION -->
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-5 rounded-xl border border-hairline-soft shadow-sm">
        <div>
          <h3 class="font-sans font-extrabold text-lg text-ink-deep leading-tight">Restaurant Analytics</h3>
          <p class="font-sans text-xs text-stone mt-1">Monitor sales performance, order types, and best-selling menus in real-time.</p>
        </div>

        <!-- Filter Controls -->
        <div class="flex items-center gap-3 w-full sm:w-auto">
          <!-- Month Dropdown -->
          <div class="flex-1 sm:flex-none w-full sm:w-44">
            <SelectInput 
              v-model="selectedMonth" 
              :options="months"
              placeholder="Select Month"
            />
          </div>

          <!-- Year Dropdown -->
          <div class="flex-1 sm:flex-none w-full sm:w-36">
            <SelectInput 
              v-model="selectedYear" 
              :options="years"
              placeholder="Select Year"
            />
          </div>

          <!-- Refresh Button -->
          <button 
            @click="fetchStats" 
            class="h-10 w-10 flex items-center justify-center bg-surface-soft hover:bg-surface-soft/80 border border-hairline-soft rounded-lg text-charcoal cursor-pointer active:scale-95 transition-all"
            title="Reload"
          >
            <ArrowPathIcon :class="['h-4.5 w-4.5', isLoading ? 'animate-spin text-ink-deep' : '']" />
          </button>
        </div>
      </div>

      <!-- MAIN STATISTICS CARDS GRID -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Total Revenue Card -->
        <div class="bg-white p-5 rounded-xl border border-hairline-soft shadow-sm flex flex-col justify-between gap-4">
          <div class="flex justify-between items-start">
            <div class="flex flex-col">
              <span class="font-sans font-bold text-[10px] text-stone uppercase tracking-wider">Total Revenue</span>
              <h2 class="font-sans font-black text-lg md:text-xl text-ink-deep mt-1">
                {{ formatRupiah(statsData.summary.total_revenue) }}
              </h2>
            </div>
            <div class="h-9 w-9 rounded-xl bg-ink-deep/5 text-ink-deep flex items-center justify-center shrink-0">
              <BanknotesIcon class="h-5 w-5" />
            </div>
          </div>
          <span class="text-[9px] text-stone bg-surface-soft px-2 py-1 rounded-md self-start font-semibold">
            Gross Sales
          </span>
        </div>

        <!-- 2. Estimated Net Profit Card -->
        <div class="bg-white p-5 rounded-xl border border-hairline-soft shadow-sm flex flex-col justify-between gap-4">
          <div class="flex justify-between items-start">
            <div class="flex flex-col">
              <span class="font-sans font-bold text-[10px] text-stone uppercase tracking-wider">Estimated Net Profit</span>
              <h2 class="font-sans font-black text-lg md:text-xl text-success-bg mt-1">
                {{ formatRupiah(statsData.summary.estimated_profit) }}
              </h2>
            </div>
            <div class="h-9 w-9 rounded-xl bg-success-bg/10 text-success-bg flex items-center justify-center shrink-0">
              <ArrowTrendingUpIcon class="h-5 w-5" />
            </div>
          </div>
          <span class="text-[9px] text-success-bg bg-success-bg/10 px-2 py-1 rounded-md self-start font-semibold">
            Margin Est. 70%
          </span>
        </div>

        <!-- 3. Transactions Volume Card -->
        <div class="bg-white p-5 rounded-xl border border-hairline-soft shadow-sm flex flex-col justify-between gap-4">
          <div class="flex justify-between items-start">
            <div class="flex flex-col">
              <span class="font-sans font-bold text-[10px] text-stone uppercase tracking-wider">Total Transactions</span>
              <h2 class="font-sans font-black text-lg md:text-xl text-ink-deep mt-1">
                {{ statsData.summary.total_transactions }}
              </h2>
            </div>
            <div class="h-9 w-9 rounded-xl bg-attention-bg/10 text-attention-bg flex items-center justify-center shrink-0">
              <ShoppingBagIcon class="h-5 w-5" />
            </div>
          </div>
          <span class="text-[9px] text-stone bg-surface-soft px-2 py-1 rounded-md self-start font-semibold">
            Average: {{ formatRupiah(statsData.summary.avg_order_value) }} / order
          </span>
        </div>

        <!-- 4. Total Items Sold Card -->
        <div class="bg-white p-5 rounded-xl border border-hairline-soft shadow-sm flex flex-col justify-between gap-4">
          <div class="flex justify-between items-start">
            <div class="flex flex-col">
              <span class="font-sans font-bold text-[10px] text-stone uppercase tracking-wider">Items Sold</span>
              <h2 class="font-sans font-black text-lg md:text-xl text-ink-deep mt-1">
                {{ statsData.summary.total_items_sold }}
              </h2>
            </div>
            <div class="h-9 w-9 rounded-xl bg-critical-bg/10 text-critical-bg flex items-center justify-center shrink-0">
              <CircleStackIcon class="h-5 w-5" />
            </div>
          </div>
          <span class="text-[9px] text-stone bg-surface-soft px-2 py-1 rounded-md self-start font-semibold">
            Total F&B Units
          </span>
        </div>
      </div>

      <!-- TREND CHART & BREAKDOWNS ROW -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left: Sales Trend Card -->
        <div class="lg:col-span-2 bg-white p-5 rounded-xl border border-hairline-soft shadow-sm flex flex-col">
          <div class="flex justify-between items-center mb-6">
            <div>
              <h4 class="font-sans font-bold text-sm text-ink-deep">Revenue Trend</h4>
              <p class="font-sans text-[11px] text-stone mt-0.5">Visual representation of total sales turnover for the selected period.</p>
            </div>
          </div>

          <!-- Loading state for chart -->
          <div v-if="isLoading" class="h-72 w-full bg-surface-soft/50 rounded-xl animate-pulse flex items-center justify-center text-stone text-xs font-semibold">
            Loading trend chart...
          </div>

          <div v-else-if="statsData.trend.length === 0" class="h-72 w-full flex flex-col items-center justify-center text-center text-stone gap-2">
            <ChartBarIcon class="h-10 w-10 text-stone/40" />
            <span class="text-xs font-bold">No trend data available for this period</span>
          </div>

          <!-- Chart.js Canvas -->
          <div v-else class="flex-grow min-h-[300px] relative w-full mt-4">
            <canvas ref="chartCanvas"></canvas>
          </div>
        </div>

        <!-- Right: Breakdown Metrics Card -->
        <div class="bg-white p-5 rounded-xl border border-hairline-soft shadow-sm flex flex-col justify-between gap-5">
          <div>
            <h4 class="font-sans font-bold text-sm text-ink-deep">Segmentation & Methods</h4>
            <p class="font-sans text-[11px] text-stone mt-0.5 font-normal">Proportion of payment types, order types, and booking methods.</p>
          </div>

          <div v-if="isLoading" class="flex-1 flex flex-col gap-6 animate-pulse mt-4">
            <div v-for="n in 3" :key="n" class="space-y-2">
              <div class="h-3 bg-surface-soft w-1/3 rounded"></div>
              <div class="h-2 bg-surface-soft w-full rounded"></div>
            </div>
          </div>

          <div v-else class="flex-1 flex flex-col gap-5 justify-center">
            
            <!-- Payment Channel (Cash vs QRIS) -->
            <div class="flex flex-col gap-1.5">
              <div class="flex justify-between items-center text-[11px] font-bold text-charcoal">
                <span>Payment Methods</span>
                <span class="text-stone">Cash {{ paymentPercent.cash }}% • QRIS {{ paymentPercent.qris }}%</span>
              </div>
              <div class="h-3 w-full bg-surface-soft rounded-full overflow-hidden flex">
                <div 
                  class="h-full bg-ink-deep transition-all duration-500 rounded-l-full" 
                  :style="{ width: paymentPercent.qris + '%' }" 
                  title="QRIS"
                ></div>
                <div 
                  class="h-full bg-success-bg transition-all duration-500 rounded-r-full" 
                  :style="{ width: paymentPercent.cash + '%' }" 
                  title="Cash"
                ></div>
              </div>
              <div class="flex justify-between text-[9px] font-semibold text-stone">
                <span class="flex items-center gap-1">
                  <span class="h-1.5 w-1.5 rounded-full bg-ink-deep"></span>
                  QRIS: {{ formatRupiah(statsData.breakdown.payment.qris.amount) }} ({{ statsData.breakdown.payment.qris.count }}x)
                </span>
                <span class="flex items-center gap-1">
                  <span class="h-1.5 w-1.5 rounded-full bg-success-bg"></span>
                  Cash: {{ formatRupiah(statsData.breakdown.payment.cash.amount) }} ({{ statsData.breakdown.payment.cash.count }}x)
                </span>
              </div>
            </div>

            <hr class="border-hairline-soft" />

            <!-- Order Type (Dine In vs Takeaway) -->
            <div class="flex flex-col gap-1.5">
              <div class="flex justify-between items-center text-[11px] font-bold text-charcoal">
                <span>Order Types</span>
                <span class="text-stone">Dine In {{ typePercent.dine_in }}% • Takeaway {{ typePercent.takeaway }}%</span>
              </div>
              <div class="h-3 w-full bg-surface-soft rounded-full overflow-hidden flex">
                <div 
                  class="h-full bg-ink-deep transition-all duration-500 rounded-l-full" 
                  :style="{ width: typePercent.dine_in + '%' }" 
                  title="Dine In"
                ></div>
                <div 
                  class="h-full bg-attention-bg transition-all duration-500 rounded-r-full" 
                  :style="{ width: typePercent.takeaway + '%' }" 
                  title="Takeaway"
                ></div>
              </div>
              <div class="flex justify-between text-[9px] font-semibold text-stone">
                <span class="flex items-center gap-1">
                  <span class="h-1.5 w-1.5 rounded-full bg-ink-deep"></span>
                  Dine In: {{ formatRupiah(statsData.breakdown.type.dine_in.amount) }} ({{ statsData.breakdown.type.dine_in.count }}x)
                </span>
                <span class="flex items-center gap-1">
                  <span class="h-1.5 w-1.5 rounded-full bg-attention-bg"></span>
                  Takeaway: {{ formatRupiah(statsData.breakdown.type.takeaway.amount) }} ({{ statsData.breakdown.type.takeaway.count }}x)
                </span>
              </div>
            </div>

            <hr class="border-hairline-soft" />

            <!-- Booking Channel (Cashier vs Self Order) -->
            <div class="flex flex-col gap-1.5">
              <div class="flex justify-between items-center text-[11px] font-bold text-charcoal">
                <span>Order Methods (Transactions)</span>
                <span class="text-stone">Cashier {{ methodPercent.cashier }}% • Self Order {{ methodPercent.self_order }}%</span>
              </div>
              <div class="h-3 w-full bg-surface-soft rounded-full overflow-hidden flex">
                <div 
                  class="h-full bg-ink-deep transition-all duration-500 rounded-l-full" 
                  :style="{ width: methodPercent.cashier + '%' }" 
                  title="Cashier"
                ></div>
                <div 
                  class="h-full bg-critical-bg transition-all duration-500 rounded-r-full" 
                  :style="{ width: methodPercent.self_order + '%' }" 
                  title="Self-Order"
                ></div>
              </div>
              <div class="flex justify-between text-[9px] font-semibold text-stone">
                <span class="flex items-center gap-1">
                  <span class="h-1.5 w-1.5 rounded-full bg-ink-deep"></span>
                  Via Cashier: {{ statsData.breakdown.method.cashier }} Orders
                </span>
                <span class="flex items-center gap-1">
                  <span class="h-1.5 w-1.5 rounded-full bg-critical-bg"></span>
                  Self Order QR: {{ statsData.breakdown.method.self_order }} Orders
                </span>
              </div>
            </div>

          </div>
        </div>

      </div>

      <!-- TOP SELLING PRODUCTS TABLE -->
      <div class="bg-white p-5 rounded-xl border border-hairline-soft shadow-sm flex flex-col">
        <div class="mb-4">
          <h4 class="font-sans font-bold text-sm text-ink-deep">Best Sellers</h4>
          <p class="font-sans text-[11px] text-stone mt-0.5">Top 5 food/drink items with the highest sales volume.</p>
        </div>

        <div v-if="isLoading" class="flex flex-col gap-3 animate-pulse">
          <div v-for="n in 3" :key="n" class="h-12 bg-surface-soft rounded-lg"></div>
        </div>

        <div v-else-if="statsData.top_products.length === 0" class="py-8 text-center text-stone text-xs font-semibold">
          No sales data available for this period.
        </div>

        <!-- Product Table -->
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left font-sans border-collapse">
            <thead>
              <tr class="border-b border-hairline-soft text-stone font-bold text-[10px] uppercase tracking-wider">
                <th class="py-3 px-4">Menu</th>
                <th class="py-3 px-4 text-center">Quantity Sold</th>
                <th class="py-3 px-4 text-right">Total Revenue</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-hairline-soft text-xs text-charcoal font-semibold">
              <tr v-for="(p, idx) in statsData.top_products" :key="p.id" class="hover:bg-surface-soft/20 transition-colors">
                <td class="py-3 px-4 flex items-center gap-3">
                  <span class="h-6 w-6 rounded-md bg-surface-soft text-[10px] font-bold text-stone flex items-center justify-center select-none">
                    #{{ idx + 1 }}
                  </span>
                  
                  <div class="h-8 w-8 bg-surface-soft rounded-lg flex items-center justify-center overflow-hidden border border-hairline-soft shrink-0">
                    <img v-if="p.image" :src="p.image" class="h-full w-full object-cover" />
                    <span v-else class="opacity-40 uppercase tracking-widest text-[10px] font-bold">{{ p.name.substr(0, 2) }}</span>
                  </div>

                  <span class="font-bold text-ink-deep truncate max-w-[200px]">{{ p.name }}</span>
                </td>
                <td class="py-3 px-4 text-center text-ink font-bold">
                  {{ p.qty_sold }} Units
                </td>
                <td class="py-3 px-4 text-right text-ink-deep font-bold">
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
  ChevronDownIcon,
  ChartBarIcon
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
