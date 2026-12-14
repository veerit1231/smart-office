<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import useAuth from '@/composables/useAuth'
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import {
  FileText,
  Clock,
  CheckCircle2,
  Flame,
  FilePlus2,
  Inbox,
  BarChart3,
  ArrowRight,
  Building2,
  ListChecks,
} from 'lucide-vue-next'

const props = defineProps({
  thaiYear: Number,
  stats: Object,
  monthlyStats: {
    type: Array,
    default: () => [],
  },
  departmentStats: {
    type: Array,
    default: () => [],
  },
  actionItems: {
    type: Array,
    default: () => [],
  },
  recentDocuments: {
    type: Array,
    default: () => [],
  },
})

const { user } = useAuth()
const isClerk = computed(() => ['clerk', 'admin'].includes(user.value?.role))
const isUser = computed(() => ['user', 'admin'].includes(user.value?.role))

const todayThai = computed(() =>
  new Date().toLocaleDateString('th-TH', {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  })
)

const maxMonthly = computed(() => Math.max(...props.monthlyStats.map((m) => m.total), 1))
const maxDept = computed(() => Math.max(...props.departmentStats.map((d) => Number(d.total)), 1))

const barHeight = (val, max) => {
  if (!val) return '4px'
  return `${Math.max(Math.round((val / max) * 140), 10)}px`
}

const pendingLabel = computed(() => {
  switch (user.value?.role) {
    case 'director':
      return 'รอ ผอ. พิจารณา'
    case 'clerk':
      return 'รอธุรการดำเนินการ'
    case 'user':
      return 'ค้างแก้ไข / รอรับทราบ'
    default:
      return 'รอดำเนินการ'
  }
})
</script>

<template>
  <AppLayout title="แดชบอร์ด">
    <div class="max-w-7xl mx-auto space-y-6">
      <!-- Header -->
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">
            สวัสดี, {{ user?.name }}
          </h1>
          <p class="text-sm text-slate-500 mt-0.5">
            {{ todayThai }} · ภาพรวมงานสารบรรณปี พ.ศ. {{ thaiYear }}
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
          <Link
            v-if="isUser"
            :href="route('documents.create')"
            class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-xl hover:bg-indigo-700 shadow-sm transition"
          >
            <FilePlus2 class="w-4 h-4" />
            สร้างเอกสารภายใน
          </Link>

          <Link
            v-if="isClerk"
            :href="route('documents.incoming.create')"
            class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-200 text-slate-700 text-sm font-medium rounded-xl hover:bg-slate-50 shadow-sm transition"
          >
            <Inbox class="w-4 h-4 text-purple-600" />
            รับเอกสารภายนอก
          </Link>

          <Link
            :href="route('reports.documents')"
            class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-200 text-slate-700 text-sm font-medium rounded-xl hover:bg-slate-50 shadow-sm transition"
          >
            <BarChart3 class="w-4 h-4 text-emerald-600" />
            รายงาน
          </Link>
        </div>
      </div>

      <!-- KPI Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 flex items-center justify-between">
          <div>
            <p class="text-xs font-medium text-slate-500">เอกสารปี {{ thaiYear }}</p>
            <p class="text-3xl font-bold text-slate-900 mt-1">{{ stats.total_year }}</p>
            <p class="text-xs text-slate-400 mt-1">ฉบับทั้งหมดที่เข้าถึงได้</p>
          </div>
          <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <FileText class="w-6 h-6" />
          </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 flex items-center justify-between">
          <div>
            <p class="text-xs font-medium text-slate-500">{{ pendingLabel }}</p>
            <p class="text-3xl font-bold text-amber-600 mt-1">{{ stats.pending }}</p>
            <p class="text-xs text-slate-400 mt-1">รายการที่ต้องดำเนินการ</p>
          </div>
          <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
            <Clock class="w-6 h-6" />
          </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 flex items-center justify-between">
          <div>
            <p class="text-xs font-medium text-slate-500">อนุมัติ / แจกจ่ายแล้ว</p>
            <p class="text-3xl font-bold text-emerald-600 mt-1">{{ stats.completed }}</p>
            <p class="text-xs text-slate-400 mt-1">ปี พ.ศ. {{ thaiYear }}</p>
          </div>
          <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
            <CheckCircle2 class="w-6 h-6" />
          </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 flex items-center justify-between">
          <div>
            <p class="text-xs font-medium text-slate-500">เรื่องด่วนค้างดำเนินการ</p>
            <p class="text-3xl font-bold text-rose-600 mt-1">{{ stats.urgent }}</p>
            <p class="text-xs text-slate-400 mt-1">ยังไม่แล้วเสร็จ</p>
          </div>
          <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
            <Flame class="w-6 h-6" />
          </div>
        </div>
      </div>

      <!-- Charts Row -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Monthly Chart -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200/80 shadow-sm p-6">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-6">
            <div>
              <h2 class="font-semibold text-slate-900">สถิติเอกสารรายเดือน (พ.ศ. {{ thaiYear }})</h2>
              <p class="text-xs text-slate-500">เปรียบเทียบหนังสือภายในและหนังสือรับภายนอก</p>
            </div>
            <div class="flex items-center gap-4 text-xs">
              <span class="inline-flex items-center gap-1.5 text-slate-600">
                <span class="w-2.5 h-2.5 rounded-sm bg-indigo-500"></span>
                ภายใน
              </span>
              <span class="inline-flex items-center gap-1.5 text-slate-600">
                <span class="w-2.5 h-2.5 rounded-sm bg-purple-500"></span>
                รับภายนอก
              </span>
            </div>
          </div>

          <div class="grid grid-cols-12 gap-2 items-end h-44 pt-4 border-b border-slate-100 pb-2">
            <div
              v-for="m in monthlyStats"
              :key="m.month"
              class="flex flex-col items-center justify-end h-full group relative"
            >
              <div class="opacity-0 group-hover:opacity-100 transition pointer-events-none absolute -top-9 bg-slate-900 text-white text-[10px] px-2 py-1 rounded-md whitespace-nowrap z-10 shadow">
                {{ m.month }}: {{ m.total }} (ใน {{ m.internal }} / นอก {{ m.incoming }})
              </div>

              <div class="flex items-end gap-0.5 w-full justify-center">
                <div
                  class="w-2.5 sm:w-3 bg-indigo-500 rounded-t transition-all"
                  :style="{ height: barHeight(m.internal, maxMonthly) }"
                />
                <div
                  class="w-2.5 sm:w-3 bg-purple-500 rounded-t transition-all"
                  :style="{ height: barHeight(m.incoming, maxMonthly) }"
                />
              </div>
            </div>
          </div>

          <div class="grid grid-cols-12 gap-2 pt-2 text-center">
            <span
              v-for="m in monthlyStats"
              :key="`lbl-${m.month}`"
              class="text-[11px] text-slate-500 font-medium"
            >
              {{ m.month }}
            </span>
          </div>
        </div>

        <!-- Top Departments -->
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-6 flex flex-col">
          <div class="flex items-center gap-2 mb-5">
            <Building2 class="w-4 h-4 text-indigo-600" />
            <h2 class="font-semibold text-slate-900">กลุ่มงานที่มีเอกสารมากที่สุด</h2>
          </div>

          <div v-if="departmentStats.length" class="space-y-4 flex-1">
            <div v-for="dept in departmentStats" :key="dept.name" class="space-y-1.5">
              <div class="flex justify-between text-xs">
                <span class="font-medium text-slate-700 truncate pr-2">{{ dept.name }}</span>
                <span class="font-semibold text-slate-900 shrink-0">{{ dept.total }} ฉบับ</span>
              </div>
              <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                <div
                  class="h-full bg-indigo-500 rounded-full transition-all"
                  :style="{ width: `${Math.round((Number(dept.total) / maxDept) * 100)}%` }"
                />
              </div>
            </div>
          </div>

          <div v-else class="flex-1 flex items-center justify-center text-sm text-slate-400">
            ยังไม่มีข้อมูลเอกสารในปีนี้
          </div>
        </div>
      </div>

      <!-- Bottom Lists: Action Items + Recent Documents -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Action Items -->
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
          <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
              <ListChecks class="w-4 h-4 text-amber-600" />
              <h2 class="font-semibold text-slate-900">งานที่รอคุณดำเนินการ</h2>
            </div>
            <Link
              :href="route('documents.index', { status: 'pending' })"
              class="text-xs font-medium text-indigo-600 hover:underline inline-flex items-center gap-1"
            >
              ดูทั้งหมด <ArrowRight class="w-3.5 h-3.5" />
            </Link>
          </div>

          <ul class="divide-y divide-slate-100">
            <li v-for="doc in actionItems" :key="doc.id">
              <Link
                :href="route('documents.show', doc.id)"
                class="px-6 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50 transition"
              >
                <div class="min-w-0">
                  <div class="flex items-center gap-2">
                    <span
                      v-if="doc.meta?.urgent"
                      class="px-1.5 py-0.5 text-[10px] font-semibold bg-rose-50 text-rose-600 border border-rose-200 rounded"
                    >
                      ด่วน
                    </span>
                    <span class="text-sm font-medium text-slate-800 truncate">
                      {{ doc.title }}
                    </span>
                  </div>
                  <div class="text-xs text-slate-400 mt-0.5">
                    {{ doc.doc_no || 'รอออกเลข' }} · {{ doc.department?.name || '-' }}
                  </div>
                </div>
                <StatusBadge :status="doc.status" class="shrink-0" />
              </Link>
            </li>

            <li v-if="actionItems.length === 0" class="px-6 py-8 text-center text-sm text-slate-400">
              ไม่มีงานค้างรอดำเนินการในขณะนี้
            </li>
          </ul>
        </div>

        <!-- Recent Documents -->
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
          <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
              <FileText class="w-4 h-4 text-indigo-600" />
              <h2 class="font-semibold text-slate-900">เอกสารล่าสุด</h2>
            </div>
            <Link
              :href="route('documents.index')"
              class="text-xs font-medium text-indigo-600 hover:underline inline-flex items-center gap-1"
            >
              ดูทั้งหมด <ArrowRight class="w-3.5 h-3.5" />
            </Link>
          </div>

          <ul class="divide-y divide-slate-100">
            <li v-for="doc in recentDocuments" :key="doc.id">
              <Link
                :href="route('documents.show', doc.id)"
                class="px-6 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50 transition"
              >
                <div class="min-w-0">
                  <div class="text-sm font-medium text-slate-800 truncate">
                    {{ doc.title }}
                  </div>
                  <div class="text-xs text-slate-400 mt-0.5">
                    {{ doc.doc_no || 'รอออกเลข' }} · {{ doc.creator?.name || '-' }} · {{ new Date(doc.created_at).toLocaleDateString('th-TH') }}
                  </div>
                </div>
                <StatusBadge :status="doc.status" class="shrink-0" />
              </Link>
            </li>

            <li v-if="recentDocuments.length === 0" class="px-6 py-8 text-center text-sm text-slate-400">
              ยังไม่มีเอกสารในระบบ
            </li>
          </ul>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
