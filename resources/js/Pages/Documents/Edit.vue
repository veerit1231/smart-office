<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { useForm, router } from '@inertiajs/vue3'
import dayjs from 'dayjs'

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
    : new Date().toISOString().slice(0, 10),
  file: null,
  urgent: Boolean(props.document.meta?.urgent ?? false),
  remark: '',
})

const submit = () => {
  form.post(route('documents.update', props.document.id), {
    forceFormData: true,
  })
}
</script>

<template>
  <AppLayout title="แก้ไขเอกสาร">
    <div class="py-8">
      <div class="max-w-2xl mx-auto px-6">

        <div class="flex items-center justify-between mb-6">
          <h1 class="text-2xl font-bold text-gray-800">
            ✏️ แก้ไขเอกสาร
          </h1>

          <button
            type="button"
            @click="router.visit(route('documents.show', document.id))"
            class="text-sm text-gray-600 hover:text-gray-900 underline"
          >
            ← กลับหน้ารายละเอียดเอกสาร
          </button>
        </div>

        <div
          v-if="document.status === 'rejected'"
          class="mb-4 p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded text-sm"
        >
          เอกสารนี้ถูกตีกลับ กรุณาปรับแก้ข้อมูลให้เรียบร้อยแล้วกด "ส่งเอกสารใหม่" ในหน้ารายละเอียดเอกสาร
        </div>

        <div class="bg-white shadow rounded-lg p-6">
          <form @submit.prevent="submit" class="space-y-6">

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                เรื่อง
              </label>
              <textarea
                v-model="form.title"
                rows="3"
                class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
                placeholder="ระบุเรื่องเอกสาร"
              />
              <p v-if="form.errors.title" class="text-red-600 text-sm mt-1">
                {{ form.errors.title }}
              </p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                หน่วยงาน
              </label>
              <select
                v-model="form.department_id"
                class="w-full border rounded px-3 py-2 bg-white focus:ring focus:ring-blue-200 focus:outline-none"
              >
                <option value="">-- เลือกหน่วยงาน --</option>
                <option
                  v-for="dept in departments"
                  :key="dept.id"
                  :value="dept.id"
                >
                  {{ dept.name }}
                </option>
              </select>
              <p v-if="form.errors.department_id" class="text-red-600 text-sm mt-1">
                {{ form.errors.department_id }}
              </p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                วันที่บันทึกหนังสือ
              </label>
              <input
                type="date"
                v-model="form.document_date"
                min="2000-01-01"
                max="2100-12-31"
                class="border rounded px-3 py-2"
              />
              <p v-if="form.document_date" class="text-sm text-gray-500 mt-1">
                วันที่เลือก: {{ dayjs(form.document_date).format('DD/MM/YYYY') }}
              </p>
            </div>

            <div class="flex items-center gap-2">
              <input
                id="urgent"
                type="checkbox"
                v-model="form.urgent"
                class="rounded border-gray-300 text-rose-600 focus:ring-rose-500"
              />
              <label for="urgent" class="text-sm font-medium text-rose-700 cursor-pointer">
                เรื่องด่วน
              </label>
            </div>

            <div v-if="document.type === 'incoming'">
              <label class="block text-sm font-medium text-gray-700 mb-1">
                เปลี่ยนไฟล์ PDF หลัก (ถ้าต้องการ)
              </label>
              <input
                type="file"
                accept="application/pdf"
                @change="e => form.file = e.target.files[0]"
                class="w-full border rounded p-2 text-sm"
              />
              <p v-if="form.errors.file" class="text-red-600 text-sm mt-1">
                {{ form.errors.file }}
              </p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                หมายเหตุการแก้ไข (ถ้ามี)
              </label>
              <input
                v-model="form.remark"
                type="text"
                class="w-full border rounded px-3 py-2"
                placeholder="เช่น แก้ไขชื่อเรื่อง/แนบไฟล์เพิ่มเติม"
              />
            </div>

            <div class="flex items-center justify-between pt-4 border-t">
              <button
                type="button"
                @click="router.visit(route('documents.show', document.id))"
                class="px-4 py-2 rounded border text-gray-700 hover:bg-gray-100"
              >
                ยกเลิก
              </button>

              <button
                type="submit"
                :disabled="form.processing"
                class="px-6 py-2 rounded bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50"
              >
                {{ form.processing ? 'กำลังบันทึก...' : 'บันทึกการแก้ไข' }}
              </button>
            </div>

          </form>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
