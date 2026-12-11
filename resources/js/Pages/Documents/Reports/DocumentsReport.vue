<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import ReportFilter from './Partials/ReportFilter.vue'
import ReportSummary from './Partials/ReportSummary.vue'
import ReportTable from './Partials/ReportTable.vue'
import dayjs from 'dayjs'
import { BarChart3, Download, Printer } from 'lucide-vue-next'

const props = defineProps({
  documents: Array,
  summary: Object,
  filters: Object,
  statuses: Object,
  departments: Array,
})

const statusLabels = {
  draft: 'ร่าง',
  received: 'รับเรื่องแล้ว',
  waiting_director: 'รอผู้อำนวยการ',
  approved: 'อนุมัติ',
  rejected: 'ตีกลับ',
  distributed: 'แจกจ่ายแล้ว',
  cancelled: 'ยกเลิก',
}

const exportCsv = () => {
  const headers = ['เลขที่เอกสาร', 'เรื่อง', 'ประเภท', 'กลุ่มงาน', 'ผู้สร้าง', 'สถานะ', 'วันที่']
  const rows = (props.documents || []).map((doc) => {
    const d = dayjs(doc.document_date || doc.created_at)
    const thaiDate = d.isValid() ? `${d.format('DD/MM')}/${d.year() + 543}` : '-'
    return [
      doc.doc_no || 'รอออกเลข',
      doc.title || '',
      doc.type === 'incoming' ? 'รับนอก' : 'ภายใน',
      doc.department?.name || '-',
      doc.creator?.name || '-',
      statusLabels[doc.status] || doc.status,
      thaiDate,
    ]
  })

  const escapeCsv = (val) => `"${String(val).replace(/"/g, '""')}"`
  const csvContent =
    '\uFEFF' +
    [headers, ...rows].map((row) => row.map(escapeCsv).join(',')).join('\n')

  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = `ทะเบียนเอกสาร_${dayjs().format('YYYY-MM-DD')}.csv`
  link.click()
  URL.revokeObjectURL(url)
}

const printPage = () => {
  window.print()
}
</script>

<template>
  <AppLayout title="รายงานเอกสาร">
    <div class="max-w-7xl mx-auto space-y-6">
      <!-- Header -->
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <BarChart3 class="w-5 h-5" />
          </div>
          <div>
            <h1 class="text-2xl font-bold text-slate-900">รายงานและทะเบียนคุมเอกสาร</h1>
            <p class="text-sm text-slate-500">สรุปสถิติ กรองข้อมูลตามช่วงเวลา และส่งออกไฟล์ทะเบียนคุมได้ทันที</p>
          </div>
        </div>

        <div class="flex items-center gap-2.5 print:hidden">
          <button
            type="button"
            @click="exportCsv"
            class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 text-white text-sm font-medium rounded-xl hover:bg-emerald-700 shadow-sm transition"
          >
            <Download class="w-4 h-4" />
            Export Excel (.csv)
          </button>

          <button
            type="button"
            @click="printPage"
            class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-200 text-slate-700 text-sm font-medium rounded-xl hover:bg-slate-50 shadow-sm transition"
          >
            <Printer class="w-4 h-4" />
            พิมพ์รายงาน
          </button>
        </div>
      </div>

      <ReportFilter
        :filters="filters"
        :departments="departments"
        :statuses="statuses || statusLabels"
      />

      <ReportSummary :summary="summary" />

      <ReportTable :documents="documents" />
    </div>
  </AppLayout>
</template>
