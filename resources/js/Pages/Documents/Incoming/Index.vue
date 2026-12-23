<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import { Link, router } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import debounce from 'lodash/debounce'
import dayjs from 'dayjs'
import { Inbox, Plus, Search, RotateCcw, ExternalLink } from 'lucide-vue-next'

const props = defineProps({
  documents: Object,
  departments: Array,
  statuses: {
    type: Object,
    default: () => ({}),
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
})

const filterForm = ref({
  search: props.filters.search || '',
  status: props.filters.status || '',
  department: props.filters.department || '',
})

watch(
  filterForm,
  debounce(() => {
    router.get(route('documents.incoming.index'), filterForm.value, {
      preserveState: true,
      replace: true,
    })
  }, 350),
  { deep: true }
)

const hasFilters = computed(() =>
  Boolean(filterForm.value.search || filterForm.value.status || filterForm.value.department)
)

const resetFilters = () => {
  filterForm.value = { search: '', status: '', department: '' }
}

const formatThaiDate = (dateStr) => {
  if (!dateStr) return '-'
  const d = dayjs(dateStr)
  if (!d.isValid()) return '-'
  return `${d.format('DD/MM')}/${d.year() + 543}`
}
</script>

<template>
  <AppLayout title="เอกสารรับภายนอก">
    <div class="max-w-7xl mx-auto space-y-6">
      <!-- Header -->
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
            <Inbox class="w-5 h-5" />
          </div>
          <div>
            <h1 class="text-2xl font-bold text-slate-900">ทะเบียนเอกสารรับภายนอก</h1>
            <p class="text-sm text-slate-500">รายการหนังสือรับจากภายนอกและติดตามสถานะการพิจารณา</p>
          </div>
        </div>

        <Link
          :href="route('documents.incoming.create')"
          class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-xl hover:bg-indigo-700 shadow-sm transition"
        >
          <Plus class="w-4 h-4" />
          รับเอกสารภายนอก
        </Link>
      </div>

      <!-- Filter Bar -->
      <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-center">
        <div class="relative lg:col-span-2">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input
            v-model="filterForm.search"
            type="text"
            placeholder="ค้นหาเลขรับ / ชื่อเรื่อง..."
            class="w-full pl-10 pr-3.5 py-2 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
          />
        </div>

        <select
          v-model="filterForm.department"
          class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-xl bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
        >
          <option value="">ทุกหน่วยงาน</option>
          <option v-for="dept in departments" :key="dept.id" :value="dept.id">
            {{ dept.name }}
          </option>
        </select>

        <div class="flex items-center gap-2">
          <select
            v-model="filterForm.status"
            class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-xl bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
          >
            <option value="">ทุกสถานะ</option>
            <option v-for="(label, key) in statuses" :key="key" :value="key">
              {{ label }}
            </option>
          </select>

          <button
            v-if="hasFilters"
            type="button"
            @click="resetFilters"
            class="p-2 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-rose-50 transition shrink-0"
            title="ล้างตัวกรอง"
          >
            <RotateCcw class="w-4 h-4" />
          </button>
        </div>
      </div>

      <!-- Table -->
      <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs uppercase tracking-wider">
              <tr>
                <th class="px-4 py-3.5 w-36">เลขรับ</th>
                <th class="px-4 py-3.5">เรื่อง</th>
                <th class="px-4 py-3.5 w-44">หน่วยงาน</th>
                <th class="px-4 py-3.5 w-36">สถานะ</th>
                <th class="px-4 py-3.5 w-32">วันที่รับ</th>
                <th class="px-4 py-3.5 text-right w-28">จัดการ</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="doc in documents.data" :key="doc.id" class="hover:bg-slate-50/80 transition">
                <td class="px-4 py-3.5 font-mono text-xs font-semibold text-indigo-700">
                  {{ doc.doc_no ?? '-' }}
                </td>
                <td class="px-4 py-3.5">
                  <div class="flex items-start gap-2">
                    <Link
                      :href="route('documents.show', doc.id)"
                      class="font-medium text-slate-800 hover:text-indigo-600 line-clamp-2"
                    >
                      {{ doc.title }}
                    </Link>
                    <span
                      v-if="doc.meta?.urgent"
                      class="px-2 py-0.5 text-[11px] font-semibold bg-rose-100 text-rose-700 rounded-full shrink-0"
                    >
                      ด่วน
                    </span>
                  </div>
                </td>
                <td class="px-4 py-3.5 text-slate-600">{{ doc.department?.name ?? '-' }}</td>
                <td class="px-4 py-3.5">
                  <StatusBadge :status="doc.status" />
                </td>
                <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                  {{ formatThaiDate(doc.meta?.received_date || doc.created_at) }}
                </td>
                <td class="px-4 py-3.5 text-right">
                  <Link
                    :href="route('documents.show', doc.id)"
                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium bg-indigo-50 text-indigo-700 hover:bg-indigo-600 hover:text-white transition"
                  >
                    <ExternalLink class="w-3.5 h-3.5" />
                    เปิดดู
                  </Link>
                </td>
              </tr>
              <tr v-if="!documents.data?.length">
                <td colspan="6" class="px-4 py-10 text-center text-slate-400">
                  ไม่พบรายการเอกสารรับภายนอก
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div
          v-if="documents.links && documents.links.length > 3"
          class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap justify-between items-center gap-3 text-xs text-slate-500"
        >
          <span>
            แสดง {{ documents.from ?? 0 }}–{{ documents.to ?? 0 }} จาก {{ documents.total ?? 0 }} รายการ
          </span>

          <div class="flex gap-1 flex-wrap">
            <button
              v-for="link in documents.links"
              :key="link.label"
              v-html="link.label"
              :disabled="!link.url"
              class="px-3 py-1.5 rounded-lg border text-xs font-medium transition"
              :class="{
                'bg-indigo-600 text-white border-indigo-600': link.active,
                'bg-white text-slate-600 border-slate-200 hover:bg-slate-100': !link.active && link.url,
                'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed': !link.url,
              }"
              @click="link.url && router.visit(link.url, { preserveState: true })"
            />
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
