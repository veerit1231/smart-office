<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { Link, useForm } from '@inertiajs/vue3'
import dayjs from 'dayjs'
import {
  Inbox,
  ArrowLeft,
  Upload,
  Building2,
  Calendar,
  Save,
  AlertCircle,
} from 'lucide-vue-next'

const props = defineProps({
  departments: {
    type: Array,
    default: () => [],
  },
  today: {
    type: String,
    default: '',
  },
})

const defaultDate = props.today || dayjs().format('YYYY-MM-DD')

const form = useForm({
  file: null,
  department_id: '',
  title: '',
  doc_no: '',
  doc_date: defaultDate,
  received_date: defaultDate,
  purpose: 'inform', // inform | consider | notify
  notify_to: '',
  remark: '',
  urgent: false,
})

const formatThaiDate = (dateStr) => {
  if (!dateStr) return ''
  const d = dayjs(dateStr)
  if (!d.isValid()) return ''
  return `${d.format('DD/MM')}/${d.year() + 543}`
}

const submit = () => {
  form.post(route('documents.incoming.store'), {
    forceFormData: true,
  })
}
</script>

<template>
  <AppLayout title="รับเอกสารภายนอก">
    <div class="max-w-4xl mx-auto space-y-6">
      <!-- Header -->
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
            <Inbox class="w-5 h-5" />
          </div>
          <div>
            <h1 class="text-2xl font-bold text-slate-900">รับเอกสารภายนอก</h1>
            <p class="text-sm text-slate-500">ลงทะเบียนหนังสือรับจากภายนอก แนบไฟล์ PDF และกำหนดผู้รับผิดชอบ</p>
          </div>
        </div>

        <Link
          :href="route('documents.incoming.index')"
          class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-800 transition"
        >
          <ArrowLeft class="w-4 h-4" />
          กลับทะเบียนรับภายนอก
        </Link>
      </div>

      <!-- Form -->
      <form @submit.prevent="submit" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-5">
        <!-- Main File -->
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1.5">
            ไฟล์เอกสาร (PDF เท่านั้น) <span class="text-rose-500">*</span>
          </label>
          <label class="flex items-center justify-between gap-3 w-full border-2 border-dashed border-slate-200 rounded-xl px-4 py-4 cursor-pointer hover:border-purple-300 hover:bg-purple-50/30 transition">
            <span class="flex items-center gap-2.5 text-sm text-slate-600 truncate">
              <Upload class="w-5 h-5 text-purple-500 shrink-0" />
              <span class="truncate">{{ form.file ? form.file.name : 'คลิกเพื่อเลือกไฟล์ PDF หนังสือรับ (สูงสุด 10 MB)' }}</span>
            </span>
            <input
              type="file"
              accept="application/pdf"
              @change="e => form.file = e.target.files[0]"
              class="hidden"
            />
          </label>
          <p v-if="form.errors.file" class="text-xs text-rose-600 mt-1.5 flex items-center gap-1">
            <AlertCircle class="w-3.5 h-3.5" /> {{ form.errors.file }}
          </p>
        </div>

        <!-- Title -->
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1.5">
            เรื่อง <span class="text-rose-500">*</span>
          </label>
          <textarea
            v-model="form.title"
            rows="3"
            class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
            placeholder="ระบุชื่อเรื่องหนังสือรับ"
          />
          <p v-if="form.errors.title" class="text-xs text-rose-600 mt-1.5 flex items-center gap-1">
            <AlertCircle class="w-3.5 h-3.5" /> {{ form.errors.title }}
          </p>
        </div>

        <!-- Department & Doc No -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">
              หน่วยงานเจ้าของเรื่อง / กลุ่มงานรับผิดชอบ <span class="text-rose-500">*</span>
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
            <p v-if="form.errors.department_id" class="text-xs text-rose-600 mt-1.5 flex items-center gap-1">
              <AlertCircle class="w-3.5 h-3.5" /> {{ form.errors.department_id }}
            </p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">
              เลขรับหนังสือ (เว้นว่างเพื่อรันอัตโนมัติ)
            </label>
            <input
              v-model="form.doc_no"
              type="text"
              class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
              placeholder="เช่น รับ 001/2569 (ระบบออกให้อัตโนมัติถ้าเว้นว่าง)"
            />
            <p v-if="form.errors.doc_no" class="text-xs text-rose-600 mt-1.5">
              {{ form.errors.doc_no }}
            </p>
          </div>
        </div>

        <!-- Dates -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">
              ลงวันที่หนังสือ <span class="text-rose-500">*</span>
            </label>
            <div class="relative">
              <Calendar class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                type="date"
                v-model="form.doc_date"
                class="w-full pl-10 pr-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
              />
            </div>
            <p v-if="form.doc_date" class="text-xs text-slate-500 mt-1">
              พ.ศ.: {{ formatThaiDate(form.doc_date) }}
            </p>
            <p v-if="form.errors.doc_date" class="text-xs text-rose-600 mt-1">
              {{ form.errors.doc_date }}
            </p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">
              วันที่รับหนังสือ <span class="text-rose-500">*</span>
            </label>
            <div class="relative">
              <Calendar class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                type="date"
                v-model="form.received_date"
                class="w-full pl-10 pr-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
              />
            </div>
            <p v-if="form.received_date" class="text-xs text-slate-500 mt-1">
              พ.ศ.: {{ formatThaiDate(form.received_date) }}
            </p>
            <p v-if="form.errors.received_date" class="text-xs text-rose-600 mt-1">
              {{ form.errors.received_date }}
            </p>
          </div>
        </div>

        <!-- Purpose -->
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-2">
            วัตถุประสงค์ / เรียนเพื่อ
          </label>
          <div class="flex flex-wrap gap-4 text-sm text-slate-700">
            <label class="inline-flex items-center gap-2 cursor-pointer">
              <input type="radio" value="inform" v-model="form.purpose" class="text-indigo-600 focus:ring-indigo-500" />
              <span>เพื่อโปรดทราบ</span>
            </label>
            <label class="inline-flex items-center gap-2 cursor-pointer">
              <input type="radio" value="consider" v-model="form.purpose" class="text-indigo-600 focus:ring-indigo-500" />
              <span>เพื่อโปรดพิจารณา</span>
            </label>
            <label class="inline-flex items-center gap-2 cursor-pointer">
              <input type="radio" value="notify" v-model="form.purpose" class="text-indigo-600 focus:ring-indigo-500" />
              <span>เห็นควรแจ้ง</span>
            </label>
          </div>

          <input
            v-if="form.purpose === 'notify'"
            v-model="form.notify_to"
            type="text"
            class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm mt-2.5 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
            placeholder="ระบุหน่วยงาน / บุคคลที่ต้องการแจ้ง"
          />
        </div>

        <!-- Remark & Urgent -->
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1.5">
            ความคิดเห็น / หมายเหตุเพิ่มเติม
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
          <span>ทำเครื่องหมายเป็นหนังสือเวียนด่วน</span>
        </label>

        <!-- Actions -->
        <div class="flex items-center justify-between pt-4 border-t border-slate-100">
          <Link
            :href="route('documents.incoming.index')"
            class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-medium text-slate-600 hover:bg-slate-50 transition"
          >
            ยกเลิก
          </Link>

          <button
            type="submit"
            :disabled="form.processing"
            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-medium hover:bg-emerald-700 shadow-sm disabled:opacity-50 transition"
          >
            <Save class="w-4 h-4" />
            {{ form.processing ? 'กำลังบันทึก...' : 'บันทึกรับเอกสาร' }}
          </button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>
