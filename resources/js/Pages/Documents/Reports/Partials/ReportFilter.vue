<script setup>
import { router } from '@inertiajs/vue3'
import { reactive } from 'vue'
import { Search, RotateCcw } from 'lucide-vue-next'

const props = defineProps({
  filters: Object,
  departments: Array,
  statuses: Object,
})

const form = reactive({
  type: props.filters?.type || '',
  department: props.filters?.department || '',
  status: props.filters?.status || '',
  from: props.filters?.from || '',
  to: props.filters?.to || '',
})

const applyFilter = () => {
  router.get(route('reports.documents'), form, {
    preserveState: true,
    replace: true,
  })
}

const resetFilter = () => {
  form.type = ''
  form.department = ''
  form.status = ''
  form.from = ''
  form.to = ''
  applyFilter()
}
</script>

<template>
  <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 print:hidden">
    <div class="grid grid-cols-1 md:grid-cols-5 gap-3.5 items-end">
      <div>
        <label class="block text-xs font-medium text-slate-500 mb-1.5">ประเภท</label>
        <select v-model="form.type" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm">
          <option value="">ทุกประเภท</option>
          <option value="incoming">รับภายนอก</option>
          <option value="internal">เอกสารภายใน</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-500 mb-1.5">กลุ่มงาน / หน่วยงาน</label>
        <select v-model="form.department" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm">
          <option value="">ทุกกลุ่มงาน</option>
          <option v-for="dept in departments" :key="dept.id" :value="dept.id">
            {{ dept.name }}
          </option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-500 mb-1.5">สถานะ</label>
        <select v-model="form.status" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm">
          <option value="">ทุกสถานะ</option>
          <option v-for="(label, key) in statuses" :key="key" :value="key">
            {{ label }}
          </option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-500 mb-1.5">ตั้งแต่วันที่</label>
        <input type="date" v-model="form.from" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm" />
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-500 mb-1.5">ถึงวันที่</label>
        <input type="date" v-model="form.to" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm" />
      </div>
    </div>

    <div class="flex items-center gap-2.5 mt-4 pt-3 border-t border-slate-100">
      <button
        type="button"
        @click="applyFilter"
        class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition"
      >
        <Search class="w-4 h-4" />
        ค้นหา
      </button>

      <button
        type="button"
        @click="resetFilter"
        class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-100 text-slate-600 text-sm font-medium rounded-lg hover:bg-slate-200 transition"
      >
        <RotateCcw class="w-4 h-4" />
        ล้างค่า
      </button>
    </div>
  </div>
</template>
