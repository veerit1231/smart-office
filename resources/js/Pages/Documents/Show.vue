<script setup>
import { computed, ref } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import StatusBadge from '@/Components/StatusBadge.vue'
import WorkflowActions from '@/Components/WorkflowActions.vue'
import DistributeModal from '@/Components/DistributeModal.vue'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  document: Object,
  canCancel: Boolean,
  canEdit: Boolean,
  canUploadAttachment: Boolean,
  users: {
    type: Array,
    default: () => [],
  },
})

const page = usePage()
const user = page.props.auth.user
const showDistributeModal = ref(false)

const attachmentForm = useForm({
  file: null,
})

/* =======================
   permission
======================= */
const canSubmitOrResubmit = computed(() => {
  if (!['draft', 'rejected'].includes(props.document.status)) return false
  if (user.role === 'admin') return true
  return props.document.created_by === user.id
})

/* =======================
   actions
======================= */
const submitDraft = () => {
  const msg = props.document.status === 'rejected'
    ? 'ต้องการส่งเอกสารที่แก้ไขแล้วกลับเข้าสู่ระบบหรือไม่?'
    : 'เมื่อส่งเอกสารแล้วจะไม่สามารถแก้ไขได้ ต้องการส่งหรือไม่?'

  if (!confirm(msg)) {
    return
  }

  router.post(route('documents.submit-user', props.document.id), {}, {
    preserveScroll: true,
  })
}

const uploadAttachment = () => {
  if (!attachmentForm.file) return
  attachmentForm.post(route('documents.attachments.store', props.document.id), {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => attachmentForm.reset(),
  })
}

const actionLabelMap = {
  created: 'สร้างเอกสาร',
  updated: 'แก้ไขเอกสาร',
  received: 'รับเอกสารภายนอกเข้าระบบ',
  submit_user: 'ผู้ใช้ส่งเอกสาร',
  resubmit_user: 'แก้ไขและส่งเอกสารใหม่',
  submit_clerk: 'เสนอผู้บริหาร',
  approve: 'อนุมัติ',
  reject: 'ตีกลับ',
  cancel: 'ยกเลิกเอกสาร',
  distribute: 'แจกจ่าย',
}
</script>

<template>
  <AppLayout title="รายละเอียดเอกสาร">
    <div class="p-6 max-w-5xl mx-auto space-y-6">

      <!-- ========================= -->
      <!-- Header -->
      <!-- ========================= -->
      <div class="bg-white rounded shadow p-4 space-y-2">
        <div class="flex items-start justify-between gap-4">
          <div>
            <h1 class="text-xl font-bold flex items-center gap-3">
              📄 {{ document.title }}
              <StatusBadge :status="document.status" />
            </h1>

            <div class="text-sm text-gray-600 mt-1">
              เลขเอกสาร: {{ document.doc_no ?? '-' }}
              <span v-if="document.department">
                · หน่วยงาน: {{ document.department.name }}
              </span>
            </div>
          </div>

          <div class="text-right text-sm text-gray-500">
            <div>ประเภท: {{ document.type === 'incoming' ? 'รับภายนอก' : 'ภายใน' }}</div>
            <div>
              สร้างเมื่อ:
              {{ new Date(document.created_at).toLocaleDateString('th-TH') }}
            </div>
          </div>
        </div>
      </div>

      <!-- ========================= -->
      <!-- Main File & Attachments (Private Authorized Routes) -->
      <!-- ========================= -->
      <div
        v-if="document.file_path || (document.attachments && document.attachments.length) || canUploadAttachment"
        class="bg-white rounded shadow p-4 space-y-3"
      >
        <h2 class="font-semibold">📎 ไฟล์เอกสารและไฟล์แนบ</h2>

        <div v-if="document.file_path">
          <a
            :href="route('documents.file', document.id)"
            target="_blank"
            class="inline-flex items-center gap-2 text-sm text-blue-600 hover:underline"
          >
            เปิดดูไฟล์เอกสารหลัก (PDF)
          </a>
        </div>

        <ul v-if="document.attachments && document.attachments.length" class="space-y-1 text-sm">
          <li v-for="att in document.attachments" :key="att.id">
            <a
              :href="route('documents.attachments.show', [document.id, att.id])"
              target="_blank"
              class="text-blue-600 hover:underline"
            >
              📄 {{ att.file_name }}
            </a>
          </li>
        </ul>

        <form
          v-if="canUploadAttachment"
          @submit.prevent="uploadAttachment"
          class="pt-2 border-t flex flex-wrap items-center gap-3"
        >
          <input
            type="file"
            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
            @change="e => attachmentForm.file = e.target.files[0]"
            class="text-sm border rounded p-1.5"
          />
          <button
            type="submit"
            :disabled="!attachmentForm.file || attachmentForm.processing"
            class="px-3 py-1.5 bg-gray-800 text-white text-sm rounded disabled:opacity-50"
          >
            {{ attachmentForm.processing ? 'กำลังอัปโหลด...' : 'อัปโหลดไฟล์แนบ' }}
          </button>
          <p v-if="attachmentForm.errors.file" class="text-sm text-red-600 w-full">
            {{ attachmentForm.errors.file }}
          </p>
        </form>
      </div>

      <!-- ========================= -->
      <!-- Edit / Submit / Resubmit -->
      <!-- ========================= -->
      <div
        v-if="canEdit || canSubmitOrResubmit"
        class="bg-white p-4 rounded shadow flex flex-wrap items-center justify-end gap-3"
      >
        <Link
          v-if="canEdit"
          :href="route('documents.edit', document.id)"
          class="px-4 py-2 bg-amber-500 text-white rounded hover:bg-amber-600"
        >
          ✏️ แก้ไขเอกสาร
        </Link>

        <button
          v-if="canSubmitOrResubmit"
          class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700"
          @click="submitDraft"
        >
          {{ document.status === 'rejected' ? 'ส่งเอกสารใหม่' : 'ส่งเอกสาร' }}
        </button>
      </div>

      <!-- ========================= -->
      <!-- Workflow Actions -->
      <!-- ========================= -->
      <WorkflowActions
        v-if="!['draft', 'cancelled'].includes(document.status)"
        :document="document"
        :can-cancel="canCancel"
        @open-distribute="showDistributeModal = true"
      />

      <div
        v-if="document.status === 'cancelled'"
        class="bg-red-50 border border-red-200 text-red-700 p-4 rounded"
      >
        เอกสารฉบับนี้ถูกยกเลิกแล้ว ไม่สามารถดำเนินการต่อได้
      </div>

      <!-- ========================= -->
      <!-- Distributions -->
      <!-- ========================= -->
      <div
        v-if="document.distributions && document.distributions.length"
        class="bg-white rounded shadow p-4 space-y-2"
      >
        <h2 class="font-semibold">📤 รายชื่อผู้รับแจกจ่าย</h2>
        <div class="flex flex-wrap gap-2">
          <span
            v-for="dist in document.distributions"
            :key="dist.id"
            class="px-2.5 py-1 text-xs bg-indigo-50 text-indigo-700 rounded-full"
          >
            {{ dist.user?.name ?? 'ผู้ใช้' }}
          </span>
        </div>
      </div>

      <!-- ========================= -->
      <!-- Timeline -->
      <!-- ========================= -->
      <div class="bg-white rounded shadow p-4">
        <h2 class="font-semibold mb-4">ประวัติการดำเนินการ</h2>

        <ul class="relative space-y-6">
          <li
            v-for="(log, index) in document.logs"
            :key="log.id"
            class="relative pl-8"
          >
            <span
              class="absolute left-0 top-1 w-3 h-3 rounded-full bg-gray-400"
            />

            <span
              v-if="index !== document.logs.length - 1"
              class="absolute left-1.5 top-4 h-full w-px bg-gray-300"
            />

            <div class="bg-gray-50 rounded p-3">
              <div class="text-sm font-medium">
                {{ actionLabelMap[log.action] ?? log.action }}
              </div>

              <div class="text-xs text-gray-500">
                โดย {{ log.user?.name ?? 'ระบบ' }}
                · {{ new Date(log.created_at).toLocaleString('th-TH') }}
              </div>

              <div
                v-if="log.remark"
                class="mt-1 text-sm text-gray-700 italic"
              >
                “{{ log.remark }}”
              </div>
            </div>
          </li>

          <li
            v-if="!document.logs || document.logs.length === 0"
            class="text-sm text-gray-500"
          >
            ยังไม่มีประวัติการดำเนินการ
          </li>
        </ul>
      </div>

    </div>

    <DistributeModal
      v-if="showDistributeModal"
      :document="document"
      :users="users"
      @close="showDistributeModal = false"
    />
  </AppLayout>
</template>
