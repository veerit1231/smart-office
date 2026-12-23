<script setup>
import { AlertTriangle, CheckCircle2, X } from 'lucide-vue-next'

defineProps({
  show: Boolean,
  title: {
    type: String,
    default: 'ยืนยันการดำเนินการ',
  },
  message: {
    type: String,
    default: '',
  },
  confirmText: {
    type: String,
    default: 'ยืนยัน',
  },
  cancelText: {
    type: String,
    default: 'ยกเลิก',
  },
  danger: {
    type: Boolean,
    default: false,
  },
  loading: {
    type: Boolean,
    default: false,
  },
})

defineEmits(['confirm', 'cancel'])
</script>

<template>
  <div
    v-if="show"
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
  >
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-md p-6 space-y-4">
      <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-3">
          <div
            class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
            :class="danger ? 'bg-rose-50 text-rose-600' : 'bg-indigo-50 text-indigo-600'"
          >
            <AlertTriangle v-if="danger" class="w-5 h-5" />
            <CheckCircle2 v-else class="w-5 h-5" />
          </div>
          <h3 class="text-lg font-bold text-slate-900">
            {{ title }}
          </h3>
        </div>

        <button
          type="button"
          :disabled="loading"
          @click="$emit('cancel')"
          class="text-slate-400 hover:text-slate-600"
        >
          <X class="w-5 h-5" />
        </button>
      </div>

      <p v-if="message" class="text-sm text-slate-600 leading-relaxed">
        {{ message }}
      </p>

      <slot />

      <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
        <button
          type="button"
          class="px-4 py-2 text-sm border border-slate-200 rounded-lg text-slate-700 hover:bg-slate-50 transition"
          :disabled="loading"
          @click="$emit('cancel')"
        >
          {{ cancelText }}
        </button>

        <button
          type="button"
          class="px-4 py-2 text-sm text-white font-medium rounded-lg disabled:opacity-50 transition"
          :class="danger ? 'bg-rose-600 hover:bg-rose-700' : 'bg-indigo-600 hover:bg-indigo-700'"
          :disabled="loading"
          @click="$emit('confirm')"
        >
          {{ loading ? 'กำลังดำเนินการ...' : confirmText }}
        </button>
      </div>
    </div>
  </div>
</template>
