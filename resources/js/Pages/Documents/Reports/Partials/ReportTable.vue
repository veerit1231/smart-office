<script setup>
import StatusBadge from '@/Components/StatusBadge.vue'
import { Link } from '@inertiajs/vue3'
import dayjs from 'dayjs'
import { ExternalLink } from 'lucide-vue-next'

defineProps({
  documents: Array,
})

const formatThaiDate = (dateStr) => {
  if (!dateStr) return '-'
  const d = dayjs(dateStr)
  if (!d.isValid()) return '-'
  return `${d.format('DD/MM')}/${d.year() + 543}`
}
</script>

<template>
  <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs uppercase tracking-wider">
          <tr>
            <th class="px-4 py-3.5 text-left w-32">เลขที่</th>
            <th class="px-4 py-3.5 text-left">เรื่อง</th>
            <th class="px-4 py-3.5 text-center w-28">ประเภท</th>
            <th class="px-4 py-3.5 text-left w-44">กลุ่มงาน</th>
            <th class="px-4 py-3.5 text-center w-36">สถานะ</th>
            <th class="px-4 py-3.5 text-center w-32">วันที่</th>
            <th class="px-4 py-3.5 text-right w-24 print:hidden">เปิดดู</th>
          </tr>
        </thead>

        <tbody class="divide-y divide-slate-100">
          <tr
            v-for="doc in documents"
            :key="doc.id"
            class="hover:bg-slate-50/80 transition"
          >
            <td class="px-4 py-3.5 font-mono text-xs font-semibold">
              <span
                v-if="doc.doc_no"
                :class="doc.status === 'cancelled' ? 'line-through text-rose-500' : 'text-indigo-700'"
              >
                {{ doc.doc_no }}
              </span>
              <span v-else class="text-slate-400 font-sans font-normal italic">รอออกเลข</span>
            </td>

            <td class="px-4 py-3.5 font-medium text-slate-800">
              {{ doc.title }}
            </td>

            <td class="px-4 py-3.5 text-center">
              <span
                class="px-2.5 py-0.5 text-xs font-medium rounded-full"
                :class="doc.type === 'incoming'
                  ? 'bg-purple-50 text-purple-700 border border-purple-200'
                  : 'bg-sky-50 text-sky-700 border border-sky-200'"
              >
                {{ doc.type === 'incoming' ? 'รับนอก' : 'ภายใน' }}
              </span>
            </td>

            <td class="px-4 py-3.5 text-slate-600">
              {{ doc.department?.name || '-' }}
            </td>

            <td class="px-4 py-3.5 text-center">
              <StatusBadge :status="doc.status" />
            </td>

            <td class="px-4 py-3.5 text-center text-xs text-slate-600">
              {{ formatThaiDate(doc.document_date || doc.created_at) }}
            </td>

            <td class="px-4 py-3.5 text-right print:hidden">
              <Link
                :href="route('documents.show', doc.id)"
                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-indigo-50 text-indigo-700 hover:bg-indigo-600 hover:text-white transition"
              >
                <ExternalLink class="w-3.5 h-3.5" />
                ดู
              </Link>
            </td>
          </tr>

          <tr v-if="!documents || documents.length === 0">
            <td colspan="7" class="px-4 py-10 text-center text-slate-400">
              ไม่พบข้อมูลเอกสารตามเงื่อนไขที่เลือก
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
