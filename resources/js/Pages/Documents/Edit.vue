<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { Link, useForm } from '@inertiajs/vue3'
import dayjs from 'dayjs'
import {
  Pencil,
  ArrowLeft,
  Save,
  Building2,
  Calendar,
  AlertCircle,
  AlertTriangle,
  Upload,
} from 'lucide-vue-next'

const props = defineProps({
  document: Object,
  departments: Array,
})

const form = useForm({
  _method: 'PUT',
  title: props.document.title ?? '',
  department_id: props.document.department_id ?? '',
  document_date: props.document.document_date
    ? String(props.document.document_date).slice(0, 10)
    : dayjs().format('YYYY-MM-DD'),
  file: null,
  urgent: Boolean(props.document.meta?.urgent ?? false),
  remark: '',
})

const formatThaiDate = (dateStr) => {
  if (!dateStr) return ''
  const d = dayjs(dateStr)
  if (!d.isValid()) return ''
  return `${d.format('DD/MM')}/${d.year() + 543}`
}

const submit = () => {
  form.post(route('documents.update', props.document.id), {
    forceFormData: true,
  })
}
</script>

<template>
  <AppLayout title="แก้ไขเอกสาร">
    <div class="max-w-3xl mx-auto space-y-6">
      <!-- Header -->
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
            <Pencil class="w-5 h-5" />
          </div>
          <div>
            <h1 class="text-2xl font-bold text-slate-900">แก้ไขเอกสาร</h1>
            <p class="text-sm text-slate-500">ปรับปรุงรายละเอียดเอกสารให้ถูกต้องก่อนส่งดำเนินการ</p>
          </div>
        </div>

        <Link
          :href="route('documents.show', document.id)"
          class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-800 transition"
        >
          <ArrowLeft class="w-4 h-4" />
          กลับหน้ารายละเอียดเอกสาร
        </Link>
      </div>

      <div
        v-if="document.status === 'rejected'"
        class="flex items-center gap-2.5 p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-sm"
      >
        <AlertTriangle class="w-5 h-5 shrink-0 text-amber-600" />
        <span>เอกสารนี้ถูกตีกลับ กรุณาปรับแก้ข้อมูลให้เรียบร้อยแล้วกด "ส่งเอกสารใหม่" ในหน้ารายละเอียดเอกสาร</span>
      </div>

      <!-- Form Card -->
      <form @submit.prevent="submit" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-5">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1.5">
            เรื่อง <span class="text-rose-500">*</span>
          </label>
          <textarea
            v-model="form.title"
            rows="3"
            class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
            placeholder="ระบุเรื่องเอกสาร"
          />
          <p v-if="form.errors.title" class="text-rose-600 text-xs mt-1.5 flex items-center gap-1">
            <AlertCircle class="w-3.5 h-3.5" /> {{ form.errors.title }}
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">
              หน่วยงาน <span class="text-rose-500">*</span>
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

        <div v-if="document.type === 'incoming'">
          <label class="block text-sm font-medium text-slate-700 mb-1.5">
            เปลี่ยนไฟล์ PDF หลัก (ถ้าต้องการ)
          </label>
          <label class="flex items-center justify-between gap-3 w-full border-2 border-dashed border-slate-200 rounded-xl px-4 py-3 cursor-pointer hover:border-indigo-300 hover:bg-indigo-50/30 transition">
            <span class="flex items-center gap-2.5 text-sm text-slate-600 truncate">
              <Upload class="w-4 h-4 text-indigo-500 shrink-0" />
              <span class="truncate">{{ form.file ? form.file.name : 'คลิกเพื่อเลือกไฟล์ PDF ใหม่ (สูงสุด 10 MB)' }}</span>
            </span>
            <input
              type="file"
              accept="application/pdf"
              @change="e => form.file = e.target.files[0]"
              class="hidden"
            />
          </label>
          <p v-if="form.errors.file" class="text-rose-600 text-xs mt-1.5">
            {{ form.errors.file }}
          </p>
        </div>

        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1.5">
            หมายเหตุการแก้ไข (ถ้ามี)
          </label>
          <input
            v-model="form.remark"
            type="text"
            class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
            placeholder="เช่น แก้ไขชื่อเรื่อง/แนบไฟล์เพิ่มเติม"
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

        <div class="flex items-center justify-between pt-4 border-t border-slate-100">
          <Link
            :href="route('documents.show', document.id)"
            class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-medium text-slate-600 hover:bg-slate-50 transition"
          >
            ยกเลิก
          </Link>

          <button
            type="submit"
            :disabled="form.processing"
            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 shadow-sm disabled:opacity-50 transition"
          >
            <Save class="w-4 h-4" />
            {{ form.processing ? 'กำลังบันทึก...' : 'บันทึกการแก้ไข' }}
          </button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>
