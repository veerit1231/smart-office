<script setup>
import { router, usePage } from '@inertiajs/vue3'
import { ref, computed } from 'vue'
import { AlertTriangle, CheckCircle2, X } from 'lucide-vue-next'

const emit = defineEmits(['open-distribute'])

const props = defineProps({
  document: Object,
  canCancel: Boolean,
})

const page = usePage()
const user = computed(() => page.props.auth?.user)

const remark = ref('')
const signedFile = ref(null)
const loading = ref(false)
const pendingAction = ref(null)
const remarkError = ref('')

const canSendToDirector = computed(() =>
  ['received', 'rejected'].includes(props.document.status) &&
  ['clerk', 'admin'].includes(user.value?.role)
)

const canApprove = computed(() =>
  props.document.status === 'waiting_director' &&
  ['director', 'admin'].includes(user.value?.role)
)

const canReject = computed(() =>
  props.document.status === 'waiting_director' &&
  ['director', 'admin'].includes(user.value?.role)
)

const canDistribute = computed(() =>
  ['approved', 'distributed'].includes(props.document.status) &&
  ['clerk', 'admin'].includes(user.value?.role)
)

const modalConfig = computed(() => {
  const docNoText = props.document.doc_no ? `เลขที่ ${props.document.doc_no}` : 'ฉบับนี้'

  const map = {
    send: {
      title: 'ยืนยันการเสนอผู้บริหาร',
      message: `ต้องการเสนอเอกสาร${docNoText} ให้ผู้อำนวยการพิจารณาใช่หรือไม่?`,
      btnText: 'ยืนยันเสนอผู้บริหาร',
      btnClass: 'bg-indigo-600 hover:bg-indigo-700',
      danger: false,
    },
    approve: {
      title: 'ยืนยันการอนุมัติเอกสาร',
      message: `ต้องการอนุมัติเอกสาร${docNoText} ใช่หรือไม่? ระบบจะส่งแจ้งเตือนไปยังผู้สร้างและธุรการ`,
      btnText: 'ยืนยันอนุมัติ',
      btnClass: 'bg-emerald-600 hover:bg-emerald-700',
      danger: false,
    },
    reject: {
      title: 'ยืนยันการตีกลับเอกสาร',
      message: `ต้องการตีกลับเอกสาร${docNoText} เพื่อให้นำไปแก้ไขใช่หรือไม่?`,
      btnText: 'ยืนยันตีกลับ',
      btnClass: 'bg-amber-600 hover:bg-amber-700',
      danger: true,
    },
    cancel: {
      title: props.document.doc_no
        ? `ยืนยันการยกเลิกเลข ${props.document.doc_no}`
        : 'ยืนยันการยกเลิกเอกสาร',
      message: 'เมื่อยกเลิกแล้วจะไม่สามารถดำเนินการต่อหรือนำเลขนี้กลับมาใช้ซ้ำได้',
      btnText: 'ยืนยันยกเลิก',
      btnClass: 'bg-rose-600 hover:bg-rose-700',
      danger: true,
    },
  }

  return pendingAction.value ? map[pendingAction.value] : null
})

const askConfirm = (type) => {
  if (loading.value) return
  remarkError.value = ''

  if ((type === 'reject' || type === 'cancel') && !remark.value.trim()) {
    remarkError.value = type === 'cancel'
      ? 'กรุณากรอกเหตุผลการยกเลิกเอกสาร / ยกเลิกเลข'
      : 'กรุณากรอกเหตุผลการตีกลับเอกสาร'
    return
  }

  pendingAction.value = type
}

const closeConfirm = () => {
  if (!loading.value) {
    pendingAction.value = null
  }
}

const executeAction = () => {
  if (!pendingAction.value || loading.value) return
  loading.value = true

  const routes = {
    send: 'documents.submit',
    approve: 'documents.approve',
    reject: 'documents.reject',
    cancel: 'documents.cancel',
  }

  const payload = { remark: remark.value }
  if (pendingAction.value === 'approve' && signedFile.value) {
    payload.signed_file = signedFile.value
  }

  router.post(
    route(routes[pendingAction.value], props.document.id),
    payload,
    {
      forceFormData: Boolean(payload.signed_file),
      preserveScroll: true,
      onFinish: () => {
        loading.value = false
        pendingAction.value = null
        remark.value = ''
        signedFile.value = null
      },
    }
  )
}
</script>

<template>
  <div
    v-if="props.document.status !== 'cancelled' &&
      (canSendToDirector || canApprove || canReject || canDistribute || canCancel)"
    class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-3"
  >
    <h3 class="font-semibold text-sm text-slate-800">
      การดำเนินการ
    </h3>

    <div>
      <textarea
        v-model="remark"
        @input="remarkError = ''"
        class="w-full border border-slate-200 rounded-xl p-3 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
        placeholder="หมายเหตุ / คำสั่งเกษียนหนังสือ (จำเป็นเมื่อตีกลับหรือยกเลิก)"
      />
      <p v-if="remarkError" class="text-xs text-rose-600 mt-1">
        {{ remarkError }}
      </p>
    </div>

    <div v-if="canApprove" class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
      <label class="font-medium text-slate-700">แนบไฟล์ฉบับลงนาม (PDF ถ้ามี):</label>
      <input
        type="file"
        accept="application/pdf"
        @change="e => signedFile = e.target.files[0] || null"
        class="border border-slate-200 rounded-lg p-1.5 bg-slate-50"
      />
    </div>

    <div class="flex gap-2 flex-wrap">
      <button
        v-if="canSendToDirector"
        type="button"
        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition"
        :disabled="loading"
        @click="askConfirm('send')"
      >
        {{ props.document.status === 'rejected' ? 'เสนอผู้บริหารอีกครั้ง' : 'เสนอผู้บริหาร' }}
      </button>

      <button
        v-if="canApprove"
        type="button"
        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg transition"
        :disabled="loading"
        @click="askConfirm('approve')"
      >
        อนุมัติ
      </button>

      <button
        v-if="canReject"
        type="button"
        class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium rounded-lg disabled:opacity-50 transition"
        :disabled="loading"
        @click="askConfirm('reject')"
      >
        ตีกลับ
      </button>

      <button
        v-if="canDistribute"
        type="button"
        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition"
        :disabled="loading"
        @click="emit('open-distribute')"
      >
        {{ props.document.status === 'distributed' ? 'แจกจ่ายเพิ่มเติม' : 'แจกจ่ายเอกสาร' }}
      </button>

      <button
        v-if="props.canCancel"
        type="button"
        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium rounded-lg transition"
        :disabled="loading"
        @click="askConfirm('cancel')"
      >
        {{ props.document.doc_no ? `ยกเลิกเลข (${props.document.doc_no})` : 'ยกเลิกเอกสาร' }}
      </button>
    </div>
  </div>

  <!-- Confirm Modal -->
  <div
    v-if="modalConfig"
    class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4"
  >
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-md p-6 space-y-4">
      <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-3">
          <div
            class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
            :class="modalConfig.danger ? 'bg-rose-50 text-rose-600' : 'bg-indigo-50 text-indigo-600'"
          >
            <AlertTriangle v-if="modalConfig.danger" class="w-5 h-5" />
            <CheckCircle2 v-else class="w-5 h-5" />
          </div>
          <h3 class="text-lg font-bold text-slate-900">
            {{ modalConfig.title }}
          </h3>
        </div>

        <button
          type="button"
          @click="closeConfirm"
          class="text-slate-400 hover:text-slate-600"
        >
          <X class="w-5 h-5" />
        </button>
      </div>

      <p class="text-sm text-slate-600 leading-relaxed">
        {{ modalConfig.message }}
      </p>

      <div
        v-if="remark.trim()"
        class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs text-slate-700"
      >
        <span class="font-semibold text-slate-500">หมายเหตุ:</span> {{ remark }}
      </div>

      <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
        <button
          type="button"
          class="px-4 py-2 text-sm border border-slate-200 rounded-lg hover:bg-slate-50"
          :disabled="loading"
          @click="closeConfirm"
        >
          ยกเลิก
        </button>

        <button
          type="button"
          class="px-4 py-2 text-sm text-white font-medium rounded-lg disabled:opacity-50 transition"
          :class="modalConfig.btnClass"
          :disabled="loading"
          @click="executeAction"
        >
          {{ loading ? 'กำลังดำเนินการ...' : modalConfig.btnText }}
        </button>
      </div>
    </div>
  </div>
</template>
