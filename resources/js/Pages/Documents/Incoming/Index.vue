<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps({
  documents: Object,
  departments: Array,
})
</script>

<template>
  <AppLayout title="เอกสารรับภายนอก">
    <div class="p-6 max-w-6xl mx-auto space-y-6">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold">📥 ทะเบียนเอกสารรับภายนอก</h1>

        <Link
          :href="route('documents.incoming.create')"
          class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 text-sm"
        >
          + รับเอกสารภายนอก
        </Link>
      </div>

      <div class="bg-white rounded shadow overflow-x-auto">
        <table class="w-full text-sm text-left">
          <thead class="bg-gray-50 border-b text-gray-600">
            <tr>
              <th class="px-4 py-3">เลขรับ</th>
              <th class="px-4 py-3">เรื่อง</th>
              <th class="px-4 py-3">หน่วยงานต้นทาง</th>
              <th class="px-4 py-3">สถานะ</th>
              <th class="px-4 py-3">วันที่รับ</th>
              <th class="px-4 py-3 text-right">จัดการ</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr v-for="doc in documents.data" :key="doc.id" class="hover:bg-gray-50">
              <td class="px-4 py-3 font-medium">{{ doc.doc_no ?? '-' }}</td>
              <td class="px-4 py-3">
                {{ doc.title }}
                <span
                  v-if="doc.meta?.urgent"
                  class="ml-2 px-1.5 py-0.5 text-xs bg-red-100 text-red-700 rounded"
                >
                  ด่วน
                </span>
              </td>
              <td class="px-4 py-3">{{ doc.department?.name ?? '-' }}</td>
              <td class="px-4 py-3">
                <StatusBadge :status="doc.status" />
              </td>
              <td class="px-4 py-3">
                {{ new Date(doc.created_at).toLocaleDateString('th-TH') }}
              </td>
              <td class="px-4 py-3 text-right">
                <Link
                  :href="route('documents.show', doc.id)"
                  class="text-blue-600 hover:underline"
                >
                  ดูรายละเอียด
                </Link>
              </td>
            </tr>
            <tr v-if="!documents.data?.length">
              <td colspan="6" class="px-4 py-6 text-center text-gray-500">
                ยังไม่มีเอกสารรับภายนอก
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </AppLayout>
</template>
