<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import useAuth from '@/composables/useAuth'
import { Link, useForm } from '@inertiajs/vue3'
import dayjs from 'dayjs'
import {
  FilePlus2,
  ArrowLeft,
  Save,
  Send,
  Upload,
  Building2,
  Calendar,
  AlertCircle,
} from 'lucide-vue-next'

const props = defineProps({
  departments: {
    type: Array,
    required: true,
  },
  today: {
    type: String,
    default: '',
  },
})

const { user } = useAuth()

const defaultDepartmentId = props.departments.some((d) => d.id === user.value?.department_id)
  ? user.value.department_id
  : ''

const form = useForm({
  title: '',
  department_id: defaultDepartmentId,
  document_date: props.today || dayjs().format('YYYY-MM-DD'),
  file: null,
  urgent: false,
  remark: '',
  submit_now: false,
})

const formatThaiDate = (dateStr) => {
  if (!dateStr) return ''
  const d = dayjs(dateStr)
  return `${d.format('DD/MM')}/${d.year() + 543}`
}

const submit = (sendNow = false) => {
  form.submit_now = sendNow
  form.post(route('documents.store'), {
    forceFormData: true,
  })
}
</script>

<template>
  <AppLayout title="สร้างเอกสารภายใน">
    <div class="max-w-3xl mx-auto space-y-6">
      <!-- Header -->
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <FilePlus2 class="w-5 h-5" />
          </div>
          <div>
            <h1 class="text-2xl font-bold text-slate-900">สร้างเอกสารภายใน</h1>
            <p class="text-sm text-slate-500">กรอกรายละเอียดเอกสาร แนบไฟล์ และเลือกบันทึกร่างหรือส่งถึงธุรการได้ทันที</p>
          </div>
        </div>

        <Link
          :href="route('documents.index')"
          class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-800 transition"
        >
          <ArrowLeft class="w-4 h-4" />
          กลับหน้ารายการเอกสาร
        </Link>
      </div>

      <!-- Form Card -->
      <form @submit.prevent="submit(false)" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-5">
        <!-- เรื่อง -->
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1.5">
            เรื่อง <span class="text-rose-500">*</span>
          </label>
          <textarea
            v-model="form.title"
            rows="3"
            class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
            placeholder="ระบุชื่อเรื่องเอกสาร (รองรับชื่อโครงการยาวได้สูงสุด 2,000 ตัวอักษร)"
          />
          <p v-if="form.errors.title" class="text-rose-600 text-xs mt-1.5 flex items-center gap-1">
            <AlertCircle class="w-3.5 h-3.5" /> {{ form.errors.title }}
          </p>
        </div>

        <!-- หน่วยงาน & วันที่ -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">
              หน่วยงานเจ้าของเรื่อง <span class="text-rose-500">*</span>
            </label>
            <div class="relative">
              <Building2 class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <select
                v-model="form.department_id"
                class="w-full pl-10 pr-3.5 py-2.5 text-sm border border-slate-200 rounded-xl bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
              >
                <option value="">-- เลือกหน่วยงาน --</option>
                <option v-for="dept in departments" :key="dept.id" :value="dept.id">
                  {{ dept.name }}
                </option>
              </select>
            </div>
            <p v-if="form.errors.department_id" class="text-rose-600 text-xs mt-1.5 flex items-center gap-1">
              <AlertCircle class="w-3.5 h-3.5" /> {{ form.errors.department_id }}
            </p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">
              วันที่บันทึกหนังสือ
            </label>
            <div class="relative">
              <Calendar class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                type="date"
                v-model="form.document_date"
                min="2000-01-01"
                max="2100-12-31"
                class="w-full pl-10 pr-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
              />
            </div>
            <p v-if="form.document_date" class="text-xs text-slate-500 mt-1.5">
              วันที่เลือก: <span class="font-medium text-slate-700">{{ formatThaiDate(form.document_date) }}</span> (พ.ศ.)
            </p>
          </div>
        </div>

        <!-- อัปโหลดไฟล์แนบหลัก -->
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1.5">
            แนบไฟล์เอกสาร (ถ้ามี)
          </label>
          <label class="flex items-center justify-between gap-3 w-full border-2 border-dashed border-slate-200 rounded-xl px-4 py-3 cursor-pointer hover:border-indigo-300 hover:bg-indigo-50/30 transition">
            <span class="flex items-center gap-2.5 text-sm text-slate-600 truncate">
              <Upload class="w-4 h-4 text-indigo-500 shrink-0" />
              <span class="truncate">{{ form.file ? form.file.name : 'คลิกเพื่อเลือกไฟล์ PDF / รูปภาพ / เอกสาร (สูงสุด 10 MB)' }}</span>
            </span>
            <input
              type="file"
              accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
              @change="e => form.file = e.target.files[0]"
              class="hidden"
            />
          </label>
          <p v-if="form.errors.file" class="text-rose-600 text-xs mt-1.5">
            {{ form.errors.file }}
          </p>
        </div>

        <!-- หมายเหตุ & ด่วน -->
        <div class="space-y-3">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">
              หมายเหตุถึงธุรการ (ถ้ามี)
            </label>
            <textarea
              v-model="form.remark"
              rows="2"
              class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
              placeholder="รายละเอียดเพิ่มเติม..."
            />
          </div>

          <label class="inline-flex items-center gap-2 text-sm text-rose-600 font-medium cursor-pointer select-none">
            <input
              type="checkbox"
              v-model="form.urgent"
              class="rounded border-slate-300 text-rose-600 focus:ring-rose-500"
            />
            <span>ทำเครื่องหมายเป็นเอกสารด่วน</span>
          </label>
        </div>

        <!-- Actions -->
        <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-slate-100">
          <Link
            :href="route('documents.index')"
            class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-medium text-slate-600 hover:bg-slate-50 transition"
          >
            ยกเลิก
          </Link>

          <div class="flex flex-wrap items-center gap-2.5">
            <button
              type="submit"
              :disabled="form.processing"
              class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-sm font-medium hover:bg-slate-50 disabled:opacity-50 transition"
            >
              <Save class="w-4 h-4 text-slate-500" />
              บันทึกร่าง
            </button>

            <button
              type="button"
              :disabled="form.processing"
              @click="submit(true)"
              class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 shadow-sm disabled:opacity-50 transition"
            >
              <Send class="w-4 h-4" />
              {{ form.processing ? 'กำลังบันทึก...' : 'บันทึกและส่งถึงธุรการ' }}
            </button>
          </div>
        </div>
      </form>
    </div>
  </AppLayout>
</template>
