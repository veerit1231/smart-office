<script setup>
import { computed, ref } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import StatusBadge from '@/Components/StatusBadge.vue'
import WorkflowActions from '@/Components/WorkflowActions.vue'
import DistributeModal from '@/Components/DistributeModal.vue'
import ConfirmModal from '@/Components/ConfirmModal.vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import {
  FileText,
  Paperclip,
  ExternalLink,
  Pencil,
  Send,
  Users,
  History,
  Check,
  AlertTriangle,
  XCircle,
  ArrowLeft,
  Upload,
  Trash2,
  CheckCircle2,
} from 'lucide-vue-next'

const props = defineProps({
  document: Object,
  canCancel: Boolean,
  canDelete: Boolean,
  canEdit: Boolean,
  canEditTitle: Boolean,
  canUploadAttachment: Boolean,
  users: {
    type: Array,
    default: () => [],
  },
})

const page = usePage()
const user = computed(() => page.props.auth?.user)
const showDistributeModal = ref(false)
const confirmState = ref({
  show: false,
  title: '',
  message: '',
  confirmText: 'ยืนยัน',
  danger: false,
  loading: false,
  onConfirm: null,
})

const attachmentForm = useForm({
  file: null,
})

const editingTitle = ref(false)
const titleForm = useForm({
  title: props.document.title || '',
  remark: '',
})

const startEditTitle = () => {
  titleForm.title = props.document.title || ''
  titleForm.remark = ''
  titleForm.clearErrors()
  editingTitle.value = true
}

const cancelEditTitle = () => {
  editingTitle.value = false
  titleForm.clearErrors()
}

const saveTitle = () => {
  titleForm.patch(route('documents.update-title', props.document.id), {
    preserveScroll: true,
    onSuccess: () => {
      editingTitle.value = false
      titleForm.remark = ''
    },
  })
}

const canSubmitOrResubmit = computed(() => {
  if (!['draft', 'rejected'].includes(props.document.status)) return false
  if (user.value?.role === 'admin') return true
  return props.document.created_by === user.value?.id
})

const myDistribution = computed(() =>
  (props.document.distributions || []).find((d) => d.user_id === user.value?.id)
)

/* =======================
   5-Step Workflow Stepper
======================= */
const steps = [
  { key: 'draft', label: 'ร่างเอกสาร' },
  { key: 'received', label: 'ธุรการรับเรื่อง' },
  { key: 'waiting_director', label: 'รอ ผอ. พิจารณา' },
  { key: 'approved', label: 'อนุมัติแล้ว' },
  { key: 'distributed', label: 'แจกจ่ายแล้ว' },
]

const currentStepIndex = computed(() => {
  const idx = steps.findIndex((s) => s.key === props.document.status)
  if (idx !== -1) return idx
  if (props.document.status === 'rejected') return 1
  return 0
})

/* =======================
   Confirm Helper & Actions
======================= */
const openConfirm = ({ title, message, confirmText = 'ยืนยัน', danger = false, onConfirm }) => {
  confirmState.value = {
    show: true,
    title,
    message,
    confirmText,
    danger,
    loading: false,
    onConfirm,
  }
}

const closeConfirm = () => {
  if (!confirmState.value.loading) {
    confirmState.value.show = false
  }
}

const runConfirm = () => {
  if (!confirmState.value.onConfirm || confirmState.value.loading) return
  confirmState.value.loading = true
  confirmState.value.onConfirm(() => {
    confirmState.value.loading = false
    confirmState.value.show = false
  })
}

const submitDraft = () => {
  const isRejected = props.document.status === 'rejected'
  openConfirm({
    title: isRejected ? 'ยืนยันการส่งเอกสารใหม่' : 'ยืนยันการส่งเอกสารถึงธุรการ',
    message: isRejected
      ? 'ต้องการส่งเอกสารที่แก้ไขแล้วกลับเข้าสู่ระบบหรือไม่?'
      : 'เมื่อส่งเอกสารแล้วจะไม่สามารถแก้ไขได้ ต้องการส่งถึงธุรการใช่หรือไม่?',
    confirmText: isRejected ? 'ส่งเอกสารใหม่' : 'ส่งเอกสาร',
    danger: false,
    onConfirm: (done) => {
      router.post(route('documents.submit-user', props.document.id), {}, {
        preserveScroll: true,
        onFinish: done,
      })
    },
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

const deleteDraft = () => {
  openConfirm({
    title: 'ยืนยันการลบเอกสารร่าง',
    message: 'ต้องการลบเอกสารร่างนี้ถาวรหรือไม่? การลบไม่สามารถย้อนกลับได้',
    confirmText: 'ลบเอกสารร่าง',
    danger: true,
    onConfirm: (done) => {
      router.delete(route('documents.destroy', props.document.id), {
        onFinish: done,
      })
    },
  })
}

const deleteAttachment = (attId) => {
  openConfirm({
    title: 'ยืนยันการลบไฟล์แนบ',
    message: 'ต้องการลบไฟล์แนบนี้ออกจากเอกสารหรือไม่?',
    confirmText: 'ลบไฟล์แนบ',
    danger: true,
    onConfirm: (done) => {
      router.delete(route('documents.attachments.destroy', [props.document.id, attId]), {
        preserveScroll: true,
        onFinish: done,
      })
    },
  })
}

const acknowledgeDocument = () => {
  router.post(route('documents.acknowledge', props.document.id), {}, {
    preserveScroll: true,
  })
}

const actionLabelMap = {
  created: 'สร้างเอกสาร',
  updated: 'แก้ไขเอกสาร',
  title_updated: 'แก้ไขชื่อเรื่องเอกสาร',
  received: 'รับเอกสารภายนอกเข้าระบบ',
  submit_user: 'ผู้ใช้ส่งเอกสาร',
  resubmit_user: 'แก้ไขและส่งเอกสารใหม่',
  submit_clerk: 'เสนอผู้บริหาร',
  approve: 'อนุมัติ',
  reject: 'ตีกลับ',
  cancel: 'ยกเลิกเอกสาร',
  distribute: 'แจกจ่าย',
  distribute_add: 'แจกจ่ายเพิ่มเติม',
  acknowledge: 'รับทราบเอกสาร',
}
</script>

<template>
  <AppLayout title="รายละเอียดเอกสาร">
    <div class="max-w-5xl mx-auto space-y-6">
      <!-- Back link -->
      <div>
        <Link
          :href="route('documents.index')"
          class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-800 transition"
        >
          <ArrowLeft class="w-4 h-4" />
          กลับหน้ารายการเอกสาร
        </Link>
      </div>

      <!-- Header Card -->
      <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-6 space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div class="space-y-1.5 flex-1 min-w-0">
            <div class="flex items-center gap-3 flex-wrap">
              <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <FileText class="w-5 h-5" />
              </div>
              <h1 v-if="!editingTitle" class="text-xl font-bold text-slate-900">
                {{ document.title }}
              </h1>
              <StatusBadge :status="document.status" />
              <button
                v-if="canEditTitle && !editingTitle"
                type="button"
                @click="startEditTitle"
                class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg transition"
                title="แก้ไขชื่อเรื่องหนังสือ (เฉพาะผู้ดูแลระบบ)"
              >
                <Pencil class="w-3.5 h-3.5" />
                แก้ไขชื่อเรื่อง
              </button>
            </div>

            <!-- ฟอร์มแก้ไขชื่อเรื่อง (เฉพาะ Admin ทุกสถานะ) -->
            <form
              v-if="canEditTitle && editingTitle"
              @submit.prevent="saveTitle"
              class="mt-2 ml-0 sm:ml-12 p-4 rounded-xl bg-amber-50/70 border border-amber-200 space-y-3"
            >
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                  ชื่อเรื่องหนังสือ <span class="text-rose-500">*</span>
                </label>
                <textarea
                  v-model="titleForm.title"
                  rows="2"
                  required
                  class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                  placeholder="ระบุชื่อเรื่องหนังสือ..."
                />
                <p v-if="titleForm.errors.title" class="text-xs text-rose-600 mt-1">
                  {{ titleForm.errors.title }}
                </p>
              </div>

              <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">
                  เหตุผลการแก้ไข (ไม่บังคับ)
                </label>
                <input
                  v-model="titleForm.remark"
                  type="text"
                  maxlength="255"
                  class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                  placeholder="เช่น แก้ไขคำผิด / ปรับชื่อเรื่องให้ตรงฉบับจริง"
                />
                <p v-if="titleForm.errors.remark" class="text-xs text-rose-600 mt-1">
                  {{ titleForm.errors.remark }}
                </p>
              </div>

              <div class="flex items-center gap-2">
                <button
                  type="submit"
                  :disabled="titleForm.processing || !titleForm.title.trim()"
                  class="inline-flex items-center gap-1.5 px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg disabled:opacity-50 transition"
                >
                  <Check class="w-3.5 h-3.5" />
                  {{ titleForm.processing ? 'กำลังบันทึก...' : 'บันทึกชื่อเรื่อง' }}
                </button>
                <button
                  type="button"
                  @click="cancelEditTitle"
                  :disabled="titleForm.processing"
                  class="px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-600 text-xs font-medium border border-slate-200 rounded-lg transition"
                >
                  ยกเลิก
                </button>
              </div>
            </form>

            <div class="text-sm text-slate-500 pl-12">
              เลขเอกสาร: <span class="font-mono font-semibold text-slate-700">{{ document.doc_no ?? 'รอออกเลข' }}</span>
              <span v-if="document.department"> · หน่วยงาน: {{ document.department.name }}</span>
              <span v-if="document.creator"> · ผู้สร้าง: {{ document.creator.name }}</span>
            </div>
          </div>

          <div class="text-right text-xs text-slate-500 space-y-1">
            <div>
              ประเภท:
              <span class="font-medium text-slate-700">
                {{ document.type === 'incoming' ? 'รับภายนอก' : 'ภายใน' }}
              </span>
            </div>
            <div>
              สร้างเมื่อ: {{ new Date(document.created_at).toLocaleDateString('th-TH') }}
            </div>
          </div>
        </div>

        <!-- 5-Step Progress Stepper -->
        <div
          v-if="!['cancelled', 'rejected'].includes(document.status)"
          class="pt-4 border-t border-slate-100"
        >
          <div class="grid grid-cols-5 gap-2">
            <div
              v-for="(step, idx) in steps"
              :key="step.key"
              class="flex flex-col items-center text-center relative"
            >
              <div
                class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-semibold border transition"
                :class="
                  idx < currentStepIndex
                    ? 'bg-emerald-500 border-emerald-500 text-white'
                    : idx === currentStepIndex
                    ? 'bg-indigo-600 border-indigo-600 text-white ring-4 ring-indigo-100'
                    : 'bg-slate-100 border-slate-200 text-slate-400'
                "
              >
                <Check v-if="idx < currentStepIndex" class="w-4 h-4" />
                <span v-else>{{ idx + 1 }}</span>
              </div>
              <span
                class="mt-1.5 text-[11px] font-medium"
                :class="idx <= currentStepIndex ? 'text-slate-700' : 'text-slate-400'"
              >
                {{ step.label }}
              </span>
            </div>
          </div>
        </div>

        <!-- Status Alert for Rejected / Cancelled -->
        <div
          v-if="document.status === 'rejected'"
          class="flex items-center gap-2.5 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm"
        >
          <AlertTriangle class="w-5 h-5 shrink-0 text-amber-600" />
          <span>เอกสารนี้ถูกตีกลับ กรุณาแก้ไขรายละเอียดหรือไฟล์แนบ แล้วกดส่งเอกสารใหม่</span>
        </div>

        <div
          v-if="document.status === 'cancelled'"
          class="flex items-center gap-2.5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm"
        >
          <XCircle class="w-5 h-5 shrink-0 text-rose-600" />
          <span>เอกสารฉบับนี้ถูกยกเลิกแล้ว ไม่สามารถดำเนินการต่อได้</span>
        </div>

        <!-- คำสั่ง / เกษียนหนังสือ ผอ. -->
        <div
          v-if="document.meta?.approved_remark"
          class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm space-y-1"
        >
          <div class="font-semibold flex items-center gap-1.5 text-emerald-800">
            <CheckCircle2 class="w-4 h-4" />
            คำสั่ง / เกษียนหนังสือผู้อำนวยการ
          </div>
          <p class="text-slate-700">{{ document.meta.approved_remark }}</p>
        </div>

        <!-- ปุ่มรับทราบเอกสารสำหรับผู้รับแจกจ่าย -->
        <div
          v-if="myDistribution"
          class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-xl border text-sm"
          :class="myDistribution.is_read ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-indigo-50 border-indigo-200 text-indigo-900'"
        >
          <span class="font-medium">
            {{ myDistribution.is_read
              ? `คุณกดรับทราบเอกสารนี้แล้ว (${new Date(myDistribution.read_at).toLocaleString('th-TH')})`
              : 'คุณได้รับแจกจ่ายเอกสารฉบับนี้ กรุณากดยืนยันการรับทราบ' }}
          </span>
          <button
            v-if="!myDistribution.is_read"
            type="button"
            @click="acknowledgeDocument"
            class="inline-flex items-center gap-1.5 px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg transition"
          >
            <Check class="w-4 h-4" />
            รับทราบเอกสาร
          </button>
        </div>
      </div>

      <!-- Main File Preview & Attachments -->
      <div
        v-if="document.file_path || (document.attachments && document.attachments.length) || canUploadAttachment"
        class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-6 space-y-4"
      >
        <div class="flex items-center justify-between">
          <h2 class="font-semibold text-slate-900 flex items-center gap-2">
            <Paperclip class="w-4 h-4 text-slate-500" />
            ไฟล์เอกสารและไฟล์แนบ
          </h2>

          <a
            v-if="document.file_path"
            :href="route('documents.file', document.id)"
            target="_blank"
            class="inline-flex items-center gap-1.5 text-xs font-medium text-indigo-600 hover:text-indigo-800"
          >
            <ExternalLink class="w-3.5 h-3.5" />
            เปิดเต็มหน้าจอ
          </a>
        </div>

        <!-- Inline PDF Preview -->
        <div v-if="document.file_path" class="rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
          <iframe
            :src="route('documents.file', document.id)"
            class="w-full h-[520px]"
            title="PDF Preview"
          />
        </div>

        <ul v-if="document.attachments && document.attachments.length" class="divide-y divide-slate-100 border border-slate-200 rounded-xl">
          <li
            v-for="att in document.attachments"
            :key="att.id"
            class="px-4 py-2.5 flex items-center justify-between text-sm hover:bg-slate-50"
          >
            <span class="flex items-center gap-2 text-slate-700">
              <FileText class="w-4 h-4 text-slate-400" />
              {{ att.file_name }}
            </span>
            <div class="flex items-center gap-3">
              <a
                :href="route('documents.attachments.show', [document.id, att.id])"
                target="_blank"
                class="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:underline"
              >
                <ExternalLink class="w-3.5 h-3.5" />
                เปิดไฟล์
              </a>
              <button
                v-if="canUploadAttachment"
                type="button"
                @click="deleteAttachment(att.id)"
                class="inline-flex items-center gap-1 text-xs font-medium text-rose-600 hover:underline"
              >
                <Trash2 class="w-3.5 h-3.5" />
                ลบ
              </button>
            </div>
          </li>
        </ul>

        <form
          v-if="canUploadAttachment"
          @submit.prevent="uploadAttachment"
          class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-3"
        >
          <input
            type="file"
            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
            @change="e => attachmentForm.file = e.target.files[0]"
            class="text-sm border border-slate-200 rounded-lg p-1.5 bg-slate-50"
          />
          <button
            type="submit"
            :disabled="!attachmentForm.file || attachmentForm.processing"
            class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-800 text-white text-sm font-medium rounded-lg hover:bg-slate-900 disabled:opacity-50 transition"
          >
            <Upload class="w-4 h-4" />
            {{ attachmentForm.processing ? 'กำลังอัปโหลด...' : 'อัปโหลดไฟล์แนบ' }}
          </button>
          <p v-if="attachmentForm.errors.file" class="text-sm text-rose-600 w-full">
            {{ attachmentForm.errors.file }}
          </p>
        </form>
      </div>

      <!-- Edit / Delete / Submit / Resubmit -->
      <div
        v-if="canEdit || canDelete || canSubmitOrResubmit"
        class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm flex flex-wrap items-center justify-end gap-3"
      >
        <button
          v-if="canDelete"
          type="button"
          @click="deleteDraft"
          class="inline-flex items-center gap-1.5 px-4 py-2 bg-rose-600 text-white text-sm font-medium rounded-lg hover:bg-rose-700 transition mr-auto"
        >
          <Trash2 class="w-4 h-4" />
          ลบเอกสารร่าง
        </button>

        <Link
          v-if="canEdit"
          :href="route('documents.edit', document.id)"
          class="inline-flex items-center gap-1.5 px-4 py-2 bg-amber-500 text-white text-sm font-medium rounded-lg hover:bg-amber-600 transition"
        >
          <Pencil class="w-4 h-4" />
          แก้ไขเอกสาร
        </Link>

        <button
          v-if="canSubmitOrResubmit"
          type="button"
          class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition"
          @click="submitDraft"
        >
          <Send class="w-4 h-4" />
          {{ document.status === 'rejected' ? 'ส่งเอกสารใหม่' : 'ส่งเอกสาร' }}
        </button>
      </div>

      <!-- Workflow Actions -->
      <WorkflowActions
        v-if="document.status !== 'cancelled'"
        :document="document"
        :can-cancel="canCancel"
        @open-distribute="showDistributeModal = true"
      />

      <!-- Distributions -->
      <div
        v-if="document.distributions && document.distributions.length"
        class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-6 space-y-3"
      >
        <h2 class="font-semibold text-slate-900 flex items-center gap-2">
          <Users class="w-4 h-4 text-slate-500" />
          รายชื่อผู้รับแจกจ่าย
        </h2>
        <div class="flex flex-wrap gap-2">
          <span
            v-for="dist in document.distributions"
            :key="dist.id"
            class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-medium rounded-full border"
            :class="dist.is_read
              ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
              : 'bg-slate-50 text-slate-600 border-slate-200'"
          >
            <Check v-if="dist.is_read" class="w-3.5 h-3.5" />
            <span>{{ dist.user?.name ?? 'ผู้ใช้' }}</span>
            <span v-if="dist.is_read && dist.read_at" class="text-[11px] opacity-75">
              ({{ new Date(dist.read_at).toLocaleDateString('th-TH') }})
            </span>
          </span>
        </div>
      </div>

      <!-- Timeline -->
      <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-6">
        <h2 class="font-semibold text-slate-900 flex items-center gap-2 mb-5">
          <History class="w-4 h-4 text-slate-500" />
          ประวัติการดำเนินการ
        </h2>

        <ul class="relative space-y-5">
          <li
            v-for="(log, index) in document.logs"
            :key="log.id"
            class="relative pl-8"
          >
            <span class="absolute left-0 top-1.5 w-3 h-3 rounded-full bg-indigo-500 ring-4 ring-indigo-50" />
            <span
              v-if="index !== document.logs.length - 1"
              class="absolute left-1.5 top-5 h-full w-px bg-slate-200"
            />

            <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3.5">
              <div class="text-sm font-semibold text-slate-800">
                {{ actionLabelMap[log.action] ?? log.action }}
              </div>

              <div class="text-xs text-slate-500 mt-0.5">
                โดย {{ log.user?.name ?? 'ระบบ' }} · {{ new Date(log.created_at).toLocaleString('th-TH') }}
              </div>

              <div v-if="log.remark" class="mt-1.5 text-sm text-slate-700 italic">
                “{{ log.remark }}”
              </div>
            </div>
          </li>

          <li v-if="!document.logs || document.logs.length === 0" class="text-sm text-slate-500">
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

    <ConfirmModal
      :show="confirmState.show"
      :title="confirmState.title"
      :message="confirmState.message"
      :confirm-text="confirmState.confirmText"
      :danger="confirmState.danger"
      :loading="confirmState.loading"
      @confirm="runConfirm"
      @cancel="closeConfirm"
    />
  </AppLayout>
</template>
