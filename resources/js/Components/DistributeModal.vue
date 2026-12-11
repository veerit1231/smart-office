<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'

const emit = defineEmits(['close'])

const props = defineProps({
  document: Object,
  users: Array,
})

const selectedUsers = ref([])
const remark = ref('')
const loading = ref(false)

const submit = () => {
  if (loading.value) return

  if (selectedUsers.value.length === 0) {
    alert('กรุณาเลือกผู้รับอย่างน้อย 1 คน')
    return
  }

  loading.value = true

  router.post(
    route('documents.distribute', props.document.id),
    {
      user_ids: selectedUsers.value,
      remark: remark.value,
    },
    {
      preserveScroll: true,
      onSuccess: () => emit('close'),
      onFinish: () => (loading.value = false),
    }
  )
}
</script>

<template>
  <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-lg p-6 space-y-4">
      <h3 class="text-lg font-bold text-slate-900">
        แจกจ่ายเอกสาร: {{ document.title }}
      </h3>

      <div class="max-h-60 overflow-y-auto border border-slate-200 rounded-xl p-3 space-y-2">
        <label
          v-for="u in users"
          :key="u.id"
          class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer hover:bg-slate-50 p-1 rounded"
        >
          <input
            type="checkbox"
            :value="u.id"
            v-model="selectedUsers"
            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
          />
          <span>{{ u.name }}</span>
        </label>
      </div>

      <textarea
        v-model="remark"
        placeholder="หมายเหตุ (ถ้ามี)"
        class="w-full border border-slate-200 rounded-xl p-3 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
      />

      <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
        <button
          type="button"
          class="px-4 py-2 text-sm border border-slate-200 rounded-lg hover:bg-slate-50"
          :disabled="loading"
          @click="emit('close')"
        >
          ยกเลิก
        </button>

        <button
          type="button"
          class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-50"
          :disabled="loading"
          @click="submit"
        >
          {{ loading ? 'กำลังแจกจ่าย...' : 'ยืนยันแจกจ่าย' }}
        </button>
      </div>
    </div>
  </div>
</template>