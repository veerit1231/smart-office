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
const loading = ref(false)

/* =======================
   permissions
======================= */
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

const confirmCancel = () => {
  if (!remark.value.trim()) {
    alert('กรุณากรอกเหตุผลการยกเลิกเอกสาร')
    return
  }

  confirmAction('cancel')
}

/* =======================
   submit
======================= */
const confirmAction = (type) => {
  if (loading.value) return
  loading.value = true

  const routes = {
    send: 'documents.submit',
    approve: 'documents.approve',
    reject: 'documents.reject',
    cancel: 'documents.cancel',
  }

  router.post(
    route(routes[type], props.document.id),
    { remark: remark.value },
    {
      preserveScroll: true,
      onFinish: () => {
        loading.value = false
        remark.value = ''
      },
    }
  )
}
</script>

<template>
  <div
    v-if="props.document.status !== 'cancelled' &&
      (canSendToDirector || canApprove || canReject || canDistribute || canCancel)"
    class="bg-white p-4 rounded shadow space-y-3"
  >
    <h3 class="font-semibold text-sm text-gray-700">
      การดำเนินการ
    </h3>

    <textarea
      v-model="remark"
      class="w-full border rounded p-2"
      placeholder="หมายเหตุ / ความเห็น"
    />

    <div class="flex gap-2 flex-wrap">
      <button
        v-if="canSendToDirector"
        class="px-4 py-2 bg-blue-600 text-white rounded"
        :disabled="loading"
        @click="confirmAction('send')"
      >
        เสนอผู้บริหาร
      </button>

      <button
        v-if="canApprove"
        class="px-4 py-2 bg-green-600 text-white rounded"
        :disabled="loading"
        @click="confirmAction('approve')"
      >
        อนุมัติ
      </button>

      <button
        v-if="canReject"
        class="px-4 py-2 bg-red-600 text-white rounded"
        :disabled="!remark.trim() || loading"
        @click="confirmAction('reject')"
      >
        ตีกลับ
      </button>

      <button
        v-if="canDistribute"
        class="px-4 py-2 bg-indigo-600 text-white rounded"
        :disabled="loading"
        @click="emit('open-distribute')"
      >
        แจกจ่ายเอกสาร
      </button>

      <button
        v-if="props.canCancel"
        class="px-4 py-2 bg-gray-700 text-white rounded"
        :disabled="loading"
        @click="confirmCancel"
      >
        ยกเลิกเอกสาร
      </button>
    </div>
  </div>

  <p
    v-if="props.document.status === 'cancelled'"
    class="text-sm text-red-600"
  >
    เอกสารฉบับนี้ถูกยกเลิกแล้ว ไม่สามารถดำเนินการต่อได้
  </p>
</template>
