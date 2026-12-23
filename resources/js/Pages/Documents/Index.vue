<script setup>
import { router, usePage, useForm, Link } from '@inertiajs/vue3'
import { ref, computed, watch } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import debounce from 'lodash/debounce'
import dayjs from 'dayjs'
import 'dayjs/locale/th'
import {
  FileText,
  Clock,
  CheckCircle2,
  XCircle,
  Search,
  Plus,
  ExternalLink,
  RotateCcw,
  Paperclip,
  ArrowUpDown,
  ArrowUp,
  ArrowDown,
  Flame,
  X,
} from 'lucide-vue-next'

dayjs.locale('th')

defineOptions({ layout: AppLayout })

const props = defineProps({
  documents: Object,
  summary: Object,
  departments: Array,
  activeDepartments: {
    type: Array,
    default: () => [],
  },
  statuses: Object,
  years: {
    type: Array,
    default: () => [],
  },
  today: {
    type: String,
    default: '',
  },
  creatorName: {
    type: String,
    default: null,
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
})

const activeDepartmentOptions = computed(() =>
  props.activeDepartments.length ? props.activeDepartments : props.departments
)

const page = usePage()
const role = computed(() => page.props.auth?.user?.role)

const filterForm = ref({
  search: props.filters.search || '',
  type: props.filters.type || '',
  status: props.filters.status || '',
  department: props.filters.department || '',
  year: props.filters.year || '',
  urgent: Boolean(props.filters.urgent),
  mine: Boolean(props.filters.mine),
  creator: props.filters.creator || '',
  sort: props.filters.sort || 'created_at',
  direction: props.filters.direction || 'desc',
  per_page: Number(props.filters.per_page) || 15,
})

watch(
  filterForm,
  debounce(() => {
    router.get(
      route('documents.index'),
      filterForm.value,
      {
        preserveState: true,
        replace: true,
      }
    )
  }, 350),
  { deep: true }
)

const hasActiveFilters = computed(() => {
  return Boolean(
    filterForm.value.search ||
    filterForm.value.type ||
    filterForm.value.status ||
    filterForm.value.department ||
    filterForm.value.year ||
    filterForm.value.urgent ||
    filterForm.value.mine ||
    filterForm.value.creator
  )
})

const filterByStatus = (statusKey) => {
  filterForm.value.status = filterForm.value.status === statusKey ? '' : statusKey
}

const resetFilters = () => {
  filterForm.value = {
    search: '',
    type: '',
    status: '',
    department: '',
    year: '',
    urgent: false,
    mine: false,
    creator: '',
    sort: 'created_at',
    direction: 'desc',
    per_page: filterForm.value.per_page || 15,
  }
}

const toggleSort = (column) => {
  if (filterForm.value.sort === column) {
    filterForm.value.direction = filterForm.value.direction === 'asc' ? 'desc' : 'asc'
  } else {
    filterForm.value.sort = column
    filterForm.value.direction = 'desc'
  }
}

const formatThaiDate = (dateStr) => {
  if (!dateStr) return '-'
  const d = dayjs(dateStr)
  if (!d.isValid()) return '-'
  return `${d.format('DD/MM')}/${d.year() + 543}`
}

const hasAttachment = (doc) => {
  return Boolean(doc.file_path || (doc.attachments_count && doc.attachments_count > 0))
}

/* =======================
   Incoming Modal
======================= */
const showIncomingModal = ref(false)
const defaultDate = props.today || dayjs().format('YYYY-MM-DD')

const incomingForm = useForm({
  file: null,
  title: '',
  department_id: '',
  doc_date: defaultDate,
  received_date: defaultDate,
  purpose: 'inform',
  notify_to: '',
  urgent: false,
})

const submitIncoming = () => {
  incomingForm.post(route('documents.incoming.store'), {
    forceFormData: true,
    onSuccess: () => {
      showIncomingModal.value = false
      incomingForm.reset()
    },
  })
}

/* =======================
   Department Modal (Admin Only)
======================= */
const showDepartmentModal = ref(false)

const departmentForm = useForm({
  name: '',
})

const submitDepartment = () => {
  departmentForm.post(route('departments.store'), {
    preserveScroll: true,
    onSuccess: () => {
      showDepartmentModal.value = false
      departmentForm.reset()
      router.reload({ only: ['departments', 'activeDepartments'] })
    },
  })
}
</script>

<template>
  <div class="max-w-7xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">รายการเอกสาร</h1>
        <p class="text-sm text-slate-500 mt-0.5">ติดตามสถานะ ค้นหา และดำเนินการเอกสารในระบบ</p>
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <Link
          v-if="role === 'user' || role === 'admin'"
          :href="route('documents.create')"
          class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-xl hover:bg-indigo-700 shadow-sm transition"
        >
          <Plus class="w-4 h-4" />
          สร้างเอกสารใหม่
        </Link>

        <button
          v-if="role === 'clerk' || role === 'admin'"
          type="button"
          @click="showIncomingModal = true"
          class="inline-flex items-center gap-2 px-4 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-xl hover:bg-sky-700 shadow-sm transition"
        >
          <Plus class="w-4 h-4" />
          รับเอกสารภายนอก
        </button>
      </div>
    </div>

    <!-- Summary Cards (คลิกเพื่อกรองสถานะได้ทุกการ์ด) -->
    <div v-if="summary" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <button
        type="button"
        @click="filterForm.status = ''"
        class="bg-white rounded-xl border p-4 shadow-sm text-left transition flex items-center gap-4"
        :class="filterForm.status === '' ? 'border-indigo-400 ring-2 ring-indigo-100' : 'border-slate-200/80 hover:border-indigo-300'"
      >
        <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
          <FileText class="w-5 h-5" />
        </div>
        <div>
          <div class="text-xs text-slate-500">เอกสารทั้งหมด</div>
          <div class="text-2xl font-bold text-slate-900">{{ summary.my_documents ?? 0 }}</div>
        </div>
      </button>

      <button
        type="button"
        @click="filterByStatus('pending')"
        class="bg-white rounded-xl border p-4 shadow-sm text-left transition flex items-center gap-4"
        :class="filterForm.status === 'pending' ? 'border-amber-400 ring-2 ring-amber-100' : 'border-slate-200/80 hover:border-amber-300'"
      >
        <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
          <Clock class="w-5 h-5" />
        </div>
        <div>
          <div class="text-xs text-slate-500">รอดำเนินการ</div>
          <div class="text-2xl font-bold text-slate-900">{{ summary.pending ?? 0 }}</div>
        </div>
      </button>

      <button
        type="button"
        @click="filterByStatus('approved')"
        class="bg-white rounded-xl border p-4 shadow-sm text-left transition flex items-center gap-4"
        :class="filterForm.status === 'approved' ? 'border-emerald-400 ring-2 ring-emerald-100' : 'border-slate-200/80 hover:border-emerald-300'"
      >
        <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
          <CheckCircle2 class="w-5 h-5" />
        </div>
        <div>
          <div class="text-xs text-slate-500">อนุมัติแล้ว</div>
          <div class="text-2xl font-bold text-slate-900">{{ summary.approved ?? 0 }}</div>
        </div>
      </button>

      <button
        type="button"
        @click="filterByStatus('rejected')"
        class="bg-white rounded-xl border p-4 shadow-sm text-left transition flex items-center gap-4"
        :class="filterForm.status === 'rejected' ? 'border-orange-400 ring-2 ring-orange-100' : 'border-slate-200/80 hover:border-orange-300'"
      >
        <div class="w-11 h-11 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0">
          <XCircle class="w-5 h-5" />
        </div>
        <div>
          <div class="text-xs text-slate-500">ถูกตีกลับ</div>
          <div class="text-2xl font-bold text-slate-900">{{ summary.rejected ?? 0 }}</div>
        </div>
      </button>
    </div>

    <!-- Filter Card -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200/80 p-5 space-y-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="lg:col-span-2">
          <label class="text-xs font-medium text-slate-500 mb-1.5 block">ค้นหา</label>
          <div class="relative">
            <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
            <input
              v-model="filterForm.search"
              placeholder="เลขเอกสาร / เรื่อง"
              class="w-full pl-9 pr-3 py-2 text-sm border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
            />
          </div>
        </div>

        <div>
          <label class="text-xs font-medium text-slate-500 mb-1.5 block">ประเภท</label>
          <select
            v-model="filterForm.type"
            class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
          >
            <option value="">ทุกประเภท</option>
            <option value="internal">ภายใน</option>
            <option value="incoming">รับนอก</option>
          </select>
        </div>

        <div>
          <label class="text-xs font-medium text-slate-500 mb-1.5 block">สถานะ</label>
          <select
            v-model="filterForm.status"
            class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
          >
            <option value="">ทุกสถานะ</option>
            <option value="pending">รอดำเนินการทั้งหมด</option>
            <option v-for="(label, key) in statuses" :key="key" :value="key">
              {{ label }}
            </option>
          </select>
        </div>

        <div>
          <label class="text-xs font-medium text-slate-500 mb-1.5 block">ปี พ.ศ.</label>
          <select
            v-model="filterForm.year"
            class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
          >
            <option value="">ทุกปี</option>
            <option v-for="y in years" :key="y" :value="y">
              ปี {{ y }}
            </option>
          </select>
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-3 pt-1 border-t border-slate-100">
        <div class="flex flex-wrap items-center gap-4">
          <div class="w-56">
            <select
              v-model="filterForm.department"
              class="w-full px-3 py-1.5 text-sm border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
            >
              <option value="">ทุกหน่วยงาน</option>
              <option v-for="d in departments" :key="d.id" :value="d.id">
                {{ d.name }}
              </option>
            </select>
          </div>

          <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer select-none">
            <input
              type="checkbox"
              v-model="filterForm.urgent"
              class="rounded border-slate-300 text-rose-600 focus:ring-rose-500"
            />
            <Flame class="w-3.5 h-3.5 text-rose-500" />
            <span>เฉพาะเรื่องด่วน</span>
          </label>

          <label v-if="role === 'user'" class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer select-none">
            <input
              type="checkbox"
              v-model="filterForm.mine"
              class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
            />
            <span>เฉพาะของฉัน</span>
          </label>

          <span
            v-if="filterForm.creator"
            class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-full"
          >
            ผู้สร้าง: {{ creatorName || `#${filterForm.creator}` }}
            <button
              type="button"
              @click="filterForm.creator = ''"
              class="text-indigo-400 hover:text-indigo-700"
              title="ล้างตัวกรองผู้สร้าง"
            >
              <X class="w-3.5 h-3.5" />
            </button>
          </span>
        </div>

        <button
          v-if="hasActiveFilters"
          type="button"
          @click="resetFilters"
          class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-rose-600 px-3 py-1.5 rounded-lg hover:bg-rose-50 transition"
        >
          <RotateCcw class="w-3.5 h-3.5" />
          ล้างตัวกรอง
        </button>
      </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200/80 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead class="bg-slate-50 border-b border-slate-200">
            <tr class="text-slate-600 text-xs uppercase tracking-wider">
              <th class="px-4 py-3.5 text-left w-32">
                <button
                  type="button"
                  @click="toggleSort('doc_no')"
                  class="inline-flex items-center gap-1 hover:text-indigo-600 transition font-semibold"
                >
                  <span>เลขที่</span>
                  <ArrowUp v-if="filterForm.sort === 'doc_no' && filterForm.direction === 'asc'" class="w-3.5 h-3.5 text-indigo-600" />
                  <ArrowDown v-else-if="filterForm.sort === 'doc_no' && filterForm.direction === 'desc'" class="w-3.5 h-3.5 text-indigo-600" />
                  <ArrowUpDown v-else class="w-3.5 h-3.5 text-slate-400" />
                </button>
              </th>
              <th class="px-4 py-3.5 text-left">เรื่อง</th>
              <th class="px-4 py-3.5 text-left w-44">หน่วยงาน</th>
              <th class="px-4 py-3.5 text-left w-36">ผู้สร้าง</th>
              <th class="px-4 py-3.5 text-left w-24">ประเภท</th>
              <th class="px-4 py-3.5 text-left w-32">
                <button
                  type="button"
                  @click="toggleSort('document_date')"
                  class="inline-flex items-center gap-1 hover:text-indigo-600 transition font-semibold"
                >
                  <span>วันที่เอกสาร</span>
                  <ArrowUp v-if="filterForm.sort === 'document_date' && filterForm.direction === 'asc'" class="w-3.5 h-3.5 text-indigo-600" />
                  <ArrowDown v-else-if="filterForm.sort === 'document_date' && filterForm.direction === 'desc'" class="w-3.5 h-3.5 text-indigo-600" />
                  <ArrowUpDown v-else class="w-3.5 h-3.5 text-slate-400" />
                </button>
              </th>
              <th class="px-4 py-3.5 text-left w-36">สถานะ</th>
              <th class="px-4 py-3.5 text-right w-28">จัดการ</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="doc in documents.data"
              :key="doc.id"
              class="hover:bg-slate-50/80 transition"
            >
              <td class="px-4 py-3.5 font-mono text-xs font-semibold">
                <Link
                  :href="route('documents.show', doc.id)"
                  class="hover:underline"
                  :class="doc.doc_no ? 'text-indigo-700' : 'text-slate-400 font-sans font-normal italic'"
                >
                  {{ doc.doc_no || 'รอออกเลข' }}
                </Link>
              </td>

              <td class="px-4 py-3.5">
                <div class="flex items-start gap-2">
                  <Link
                    :href="route('documents.show', doc.id)"
                    class="font-medium text-slate-800 hover:text-indigo-600 line-clamp-2 transition"
                    :title="doc.title"
                  >
                    {{ doc.title }}
                  </Link>

                  <span
                    v-if="hasAttachment(doc)"
                    class="inline-flex items-center text-slate-400 shrink-0 mt-0.5"
                    title="มีไฟล์แนบ"
                  >
                    <Paperclip class="w-3.5 h-3.5" />
                  </span>

                  <span
                    v-if="doc.meta?.urgent"
                    class="px-2 py-0.5 text-[11px] font-semibold bg-rose-100 text-rose-700 rounded-full shrink-0"
                  >
                    ด่วน
                  </span>
                </div>
              </td>

              <td class="px-4 py-3.5 text-slate-600">
                {{ doc.department?.name || '-' }}
              </td>

              <td class="px-4 py-3.5">
                <button
                  v-if="doc.creator"
                  type="button"
                  @click="filterForm.creator = String(doc.creator.id)"
                  class="text-indigo-600 hover:underline font-medium text-left"
                >
                  {{ doc.creator.name }}
                </button>
                <span v-else class="text-slate-400">-</span>
              </td>

              <td class="px-4 py-3.5">
                <span
                  class="px-2.5 py-0.5 text-xs font-medium rounded-full"
                  :class="doc.type === 'incoming'
                    ? 'bg-purple-50 text-purple-700 border border-purple-200'
                    : 'bg-sky-50 text-sky-700 border border-sky-200'"
                >
                  {{ doc.type === 'incoming' ? 'รับนอก' : 'ภายใน' }}
                </span>
              </td>

              <td class="px-4 py-3.5 text-slate-600 text-xs whitespace-nowrap">
                {{ formatThaiDate(doc.document_date) }}
              </td>

              <td class="px-4 py-3.5">
                <StatusBadge :status="doc.status" />
              </td>

              <td class="px-4 py-3.5 text-right">
                <Link
                  :href="route('documents.show', doc.id)"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-indigo-50 text-indigo-700 hover:bg-indigo-600 hover:text-white transition"
                >
                  <ExternalLink class="w-3.5 h-3.5" />
                  เปิดดู
                </Link>
              </td>
            </tr>

            <tr v-if="!documents.data || documents.data.length === 0">
              <td colspan="8" class="px-4 py-10 text-center text-slate-400">
                ไม่พบรายการเอกสารที่ตรงกับเงื่อนไข
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div
        v-if="documents.links"
        class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap justify-between items-center gap-3 text-xs text-slate-500"
      >
        <div class="flex items-center gap-3">
          <span>
            แสดง {{ documents.from ?? 0 }}–{{ documents.to ?? 0 }} จาก {{ documents.total ?? 0 }} รายการ
          </span>

          <div class="flex items-center gap-1.5">
            <span>แสดง</span>
            <select
              v-model.number="filterForm.per_page"
              class="px-2 py-1 text-xs border border-slate-200 rounded-md bg-white text-slate-700 focus:ring-1 focus:ring-indigo-500"
            >
              <option :value="10">10</option>
              <option :value="15">15</option>
              <option :value="30">30</option>
              <option :value="50">50</option>
            </select>
            <span>รายการ</span>
          </div>
        </div>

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

    <!-- Incoming Modal -->
    <div v-if="showIncomingModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4">
      <div class="bg-white w-full max-w-xl rounded-2xl shadow-xl border border-slate-200 p-6 space-y-4">
        <div class="flex items-center justify-between">
          <h2 class="text-lg font-bold text-slate-900">รับเอกสารภายนอก</h2>
          <button type="button" @click="showIncomingModal = false" class="text-slate-400 hover:text-slate-600">
            <X class="w-5 h-5" />
          </button>
        </div>

        <input type="file" accept="application/pdf" @change="e => incomingForm.file = e.target.files[0]" class="w-full text-sm border border-slate-200 rounded-lg p-2" />

        <input v-model="incomingForm.title" placeholder="เรื่อง" class="input" />

        <div class="space-y-1">
          <div class="flex justify-between items-center">
            <label class="text-sm font-medium text-slate-700">หน่วยงานเจ้าของเรื่อง</label>
            <button
              v-if="role === 'admin'"
              type="button"
              class="text-xs text-indigo-600 hover:underline"
              @click="showDepartmentModal = true"
            >
              + เพิ่มหน่วยงาน
            </button>
          </div>

          <select v-model="incomingForm.department_id" class="input">
            <option value="">-- เลือกหน่วยงาน --</option>
            <option v-for="dept in activeDepartmentOptions" :key="dept.id" :value="dept.id">
              {{ dept.name }}
            </option>
          </select>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="text-xs text-slate-500">ลงวันที่หนังสือ</label>
            <input type="date" v-model="incomingForm.doc_date" class="input mt-1" />
          </div>
          <div>
            <label class="text-xs text-slate-500">วันที่รับหนังสือ</label>
            <input type="date" v-model="incomingForm.received_date" class="input mt-1" />
          </div>
        </div>

        <select v-model="incomingForm.purpose" class="input">
          <option value="inform">แจ้งเพื่อทราบ</option>
          <option value="consider">พิจารณา</option>
          <option value="notify">แจ้งดำเนินการ</option>
        </select>

        <input v-model="incomingForm.notify_to" placeholder="แจ้งถึง (ถ้ามี)" class="input" />

        <div class="flex gap-5 text-sm">
          <label class="inline-flex items-center gap-2 text-rose-600 font-medium cursor-pointer">
            <input type="checkbox" v-model="incomingForm.urgent" class="rounded text-rose-600" />
            <span>เรื่องด่วน</span>
          </label>
        </div>

        <div v-if="Object.keys(incomingForm.errors).length" class="text-rose-600 text-xs space-y-1">
          <div v-for="(err, key) in incomingForm.errors" :key="key">{{ err }}</div>
        </div>

        <div class="flex justify-end gap-2 pt-2 border-t">
          <button type="button" @click="showIncomingModal = false" class="px-4 py-2 text-sm border rounded-lg hover:bg-slate-50">ยกเลิก</button>
          <button type="button" class="px-4 py-2 text-sm bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 disabled:opacity-50" :disabled="incomingForm.processing" @click="submitIncoming">
            {{ incomingForm.processing ? 'กำลังบันทึก...' : 'บันทึก' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Department Modal (Admin Only) -->
    <div v-if="showDepartmentModal && role === 'admin'" class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white w-full max-w-sm rounded-2xl shadow-xl p-6 space-y-4">
        <h2 class="text-lg font-bold text-slate-900">เพิ่มหน่วยงาน</h2>
        <input v-model="departmentForm.name" placeholder="ชื่อหน่วยงาน" class="input" />
        <div v-if="departmentForm.errors.name" class="text-rose-600 text-xs">{{ departmentForm.errors.name }}</div>
        <div class="flex justify-end gap-2">
          <button type="button" @click="showDepartmentModal = false" class="px-4 py-2 text-sm border rounded-lg">ยกเลิก</button>
          <button type="button" class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg" :disabled="departmentForm.processing" @click="submitDepartment">
            บันทึก
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.input {
  @apply w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500;
}
</style>
