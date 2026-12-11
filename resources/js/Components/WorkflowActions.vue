<script setup>
import { router, usePage } from '@inertiajs/vue3'
import { ref, computed } from 'vue'

const emit = defineEmits(['open-distribute'])

const props = defineProps({
  document: Object,
  canCancel: Boolean,
})

const page = usePage()
const user = page.props.auth.user

const remark = ref('')
const releaseNumber = ref(false)
const loading = ref(false)

const canSendToDirector = computed(() =>
  props.document.status === 'received' &&
  ['clerk', 'admin'].includes(user.role)
)

const canApprove = computed(() =>
  props.document.status === 'waiting_director' &&
  ['director', 'admin'].includes(user.role)
)

const canReject = computed(() =>
  props.document.status === 'waiting_director' &&
  ['director', 'admin'].includes(user.role)
)

const canDistribute = computed(() =>
  props.document.status === 'approved' &&
  ['clerk', 'admin'].includes(user.role)
)

const canReleaseNumber = computed(() =>
  Boolean(props.document.doc_no) &&
  ['clerk', 'admin'].includes(user.role)
)

const confirmCancel = () => {
  if (!remark.value.trim()) {
    alert('กรุณากรอกเหตุผลการยกเลิกเอกสาร / ยกเลิกเลข')
    return
  }

  const label = props.document.doc_no
    ? `ยืนยันการยกเลิกเลข ${props.document.doc_no} และยกเลิกเอกสารนี้หรือไม่?`
    : 'ยืนยันการยกเลิกเอกสารนี้หรือไม่?'

  if (!confirm(label)) return

  confirmAction('cancel')
}

const confirmAction = (type) => {
  if (loading.value) return
  loading.value = true

  const routes = {
    send: 'documents.submit',
    approve: 'documents.approve',
    reject: 'documents.reject',
    cancel: 'documents.cancel',
  }

  const payload = { remark: remark.value }
  if (type === 'cancel') {
    payload.release_number = releaseNumber.value
  }

  router.post(
    route(routes[type], props.document.id),
    payload,
    {
      preserveScroll: true,
      onFinish: () => {
        loading.value = false
        remark.value = ''
        releaseNumber.value = false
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

    <textarea
      v-model="remark"
      class="w-full border border-slate-200 rounded-xl p-3 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
      placeholder="หมายเหตุ / ความเห็น (จำเป็นเมื่อตีกลับหรือยกเลิก)"
    />

    <label
      v-if="canCancel && canReleaseNumber"
      class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer select-none"
    >
      <input
        type="checkbox"
        v-model="releaseNumber"
        class="rounded border-slate-300 text-rose-600 focus:ring-rose-500"
      />
      <span>คืนเลข {{ props.document.doc_no }} กลับเข้าทะเบียน (ใช้ได้เฉพาะกรณีเป็นเลขล่าสุดของปีนี้)</span>
    </label>

    <div class="flex gap-2 flex-wrap">
      <button
        v-if="canSendToDirector"
        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition"
        :disabled="loading"
        @click="confirmAction('send')"
      >
        เสนอผู้บริหาร
      </button>

      <button
        v-if="canApprove"
        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg transition"
        :disabled="loading"
        @click="confirmAction('approve')"
      >
        อนุมัติ
      </button>

      <button
        v-if="canReject"
        class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium rounded-lg disabled:opacity-50 transition"
        :disabled="!remark.trim() || loading"
        @click="confirmAction('reject')"
      >
        ตีกลับ
      </button>

      <button
        v-if="canDistribute"
        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition"
        :disabled="loading"
        @click="emit('open-distribute')"
      >
        แจกจ่ายเอกสาร
      </button>

      <button
        v-if="props.canCancel"
        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium rounded-lg transition"
        :disabled="loading"
        @click="confirmCancel"
      >
        {{ props.document.doc_no ? `ยกเลิกเลข (${props.document.doc_no})` : 'ยกเลิกเอกสาร' }}
      </button>
    </div>
  </div>
</template>
