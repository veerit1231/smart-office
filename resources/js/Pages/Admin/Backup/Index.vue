<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import ConfirmModal from '@/Components/ConfirmModal.vue'
import { router, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import {
  HardDriveDownload,
  Database,
  Archive,
  Download,
  Trash2,
  RefreshCw,
  CheckCircle2,
  AlertCircle,
} from 'lucide-vue-next'

const props = defineProps({
  backups: {
    type: Array,
    default: () => [],
  },
  latestBackup: {
    type: Object,
    default: null,
  },
})

const page = usePage()
const flashSuccess = computed(() => page.props.flash?.success)
const flashError = computed(() => page.props.flash?.error)

const running = ref(false)
const confirmState = ref({
  show: false,
  title: '',
  message: '',
  confirmText: 'ยืนยัน',
  danger: false,
  action: null,
})

const askBackup = (onlyDb = false) => {
  const label = onlyDb ? 'สำรองเฉพาะฐานข้อมูล' : 'สำรองข้อมูลทั้งหมด (ฐานข้อมูล + ไฟล์แนบ)'
  confirmState.value = {
    show: true,
    title: onlyDb ? 'ยืนยันการสำรองฐานข้อมูล' : 'ยืนยันการสำรองข้อมูลทั้งหมด',
    message: `ต้องการ${label}ตอนนี้หรือไม่?`,
    confirmText: 'เริ่มสำรองข้อมูล',
    danger: false,
    action: () => {
      running.value = true
      router.post(
        route('admin.backup.run'),
        { only_db: onlyDb },
        {
          preserveState: false,
          onFinish: () => {
            running.value = false
            confirmState.value.show = false
          },
        }
      )
    },
  }
}

const askDeleteBackup = (fileName) => {
  confirmState.value = {
    show: true,
    title: 'ยืนยันการลบไฟล์สำรองข้อมูล',
    message: `ต้องการลบไฟล์สำรองข้อมูล "${fileName}" ถาวรหรือไม่?`,
    confirmText: 'ลบไฟล์',
    danger: true,
    action: () => {
      running.value = true
      router.delete(route('admin.backup.destroy'), {
        data: { file: fileName },
        preserveScroll: true,
        onFinish: () => {
          running.value = false
          confirmState.value.show = false
        },
      })
    },
  }
}

const executeConfirm = () => {
  if (running.value || !confirmState.value.action) return
  confirmState.value.action()
}
</script>

<template>
  <AppLayout title="ระบบสำรองข้อมูล">
    <div class="max-w-5xl mx-auto space-y-6">
      <!-- Header -->
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <HardDriveDownload class="w-5 h-5" />
          </div>
          <div>
            <h1 class="text-2xl font-bold text-slate-900">ระบบสำรองข้อมูล (Backup)</h1>
            <p class="text-sm text-slate-500">สำรองฐานข้อมูลและไฟล์เอกสารทั้งหมดสำหรับผู้ดูแลระบบและธุรการ</p>
          </div>
        </div>

        <div class="flex flex-wrap gap-2.5">
          <button
            type="button"
            :disabled="running"
            @click="askBackup(true)"
            class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-200 text-slate-700 text-sm font-medium rounded-xl hover:bg-slate-50 disabled:opacity-50 shadow-sm transition"
          >
            <Database class="w-4 h-4 text-sky-600" />
            {{ running ? 'กำลังสำรอง...' : 'สำรองเฉพาะฐานข้อมูล' }}
          </button>

          <button
            type="button"
            :disabled="running"
            @click="askBackup(false)"
            class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 text-white text-sm font-medium rounded-xl hover:bg-emerald-700 disabled:opacity-50 shadow-sm transition"
          >
            <RefreshCw class="w-4 h-4" :class="{ 'animate-spin': running }" />
            {{ running ? 'กำลังสำรองข้อมูล...' : 'สำรองข้อมูลทั้งหมด' }}
          </button>
        </div>
      </div>

      <!-- แถบแจ้งเตือนสถานะการสำรองข้อมูล -->
      <div
        v-if="flashSuccess"
        class="flex items-center gap-3 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium"
      >
        <CheckCircle2 class="w-5 h-5 text-emerald-600 shrink-0" />
        <span>{{ flashSuccess }}</span>
      </div>

      <div
        v-if="flashError"
        class="flex items-start gap-3 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm"
      >
        <AlertCircle class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" />
        <span class="break-all">{{ flashError }}</span>
      </div>

      <!-- Backup Files Table -->
      <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
          <h2 class="font-semibold text-slate-800 flex items-center gap-2">
            <Archive class="w-4 h-4 text-slate-500" />
            ไฟล์สำรองข้อมูลในระบบ ({{ backups.length }} ไฟล์)
          </h2>
        </div>

        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs uppercase">
              <tr>
                <th class="px-6 py-3 text-left">ชื่อไฟล์</th>
                <th class="px-6 py-3 text-left w-32">ขนาด</th>
                <th class="px-6 py-3 text-left w-48">วันที่สร้าง</th>
                <th class="px-6 py-3 text-right w-44">จัดการ</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="b in backups" :key="b.name" class="hover:bg-slate-50/80">
                <td class="px-6 py-3.5 font-mono text-xs text-slate-800">{{ b.name }}</td>
                <td class="px-6 py-3.5 text-slate-600">{{ b.size }} MB</td>
                <td class="px-6 py-3.5 text-slate-600 text-xs">{{ b.created_at }}</td>
                <td class="px-6 py-3.5 text-right space-x-2">
                  <a
                    :href="route('admin.backup.download', { file: b.name })"
                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium bg-indigo-50 text-indigo-700 hover:bg-indigo-600 hover:text-white transition"
                  >
                    <Download class="w-3.5 h-3.5" />
                    ดาวน์โหลด
                  </a>

                  <button
                    type="button"
                    @click="askDeleteBackup(b.name)"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white transition"
                  >
                    <Trash2 class="w-3.5 h-3.5" />
                    ลบ
                  </button>
                </td>
              </tr>

              <tr v-if="!backups.length">
                <td colspan="4" class="px-6 py-10 text-center text-slate-400">
                  ยังไม่มีไฟล์สำรองข้อมูล กดปุ่มด้านบนเพื่อเริ่มสำรองข้อมูลได้เลย
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <ConfirmModal
      :show="confirmState.show"
      :title="confirmState.title"
      :message="confirmState.message"
      :confirm-text="confirmState.confirmText"
      :danger="confirmState.danger"
      :loading="running"
      @confirm="executeConfirm"
      @cancel="!running && (confirmState.show = false)"
    />
  </AppLayout>
</template>
