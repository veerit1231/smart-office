<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: String,
})

const statusConfig = {
  draft: {
    label: 'ร่าง',
    badgeClass: 'bg-slate-100 text-slate-700 border-slate-200',
    dotClass: 'bg-slate-400',
  },
  received: {
    label: 'รับเรื่องแล้ว',
    badgeClass: 'bg-sky-50 text-sky-700 border-sky-200',
    dotClass: 'bg-sky-500',
  },
  waiting_director: {
    label: 'รอผู้บริหาร',
    badgeClass: 'bg-amber-50 text-amber-700 border-amber-200',
    dotClass: 'bg-amber-500',
  },
  approved: {
    label: 'อนุมัติ',
    badgeClass: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    dotClass: 'bg-emerald-500',
  },
  rejected: {
    label: 'ตีกลับ',
    badgeClass: 'bg-orange-50 text-orange-700 border-orange-200',
    dotClass: 'bg-orange-500',
  },
  distributed: {
    label: 'แจกจ่ายแล้ว',
    badgeClass: 'bg-indigo-50 text-indigo-700 border-indigo-200',
    dotClass: 'bg-indigo-500',
  },
  cancelled: {
    label: 'ยกเลิก',
    badgeClass: 'bg-rose-50 text-rose-700 border-rose-200',
    dotClass: 'bg-rose-500',
  },
}

const badge = computed(() => {
  return statusConfig[props.status] ?? {
    label: props.status,
    badgeClass: 'bg-slate-100 text-slate-700 border-slate-200',
    dotClass: 'bg-slate-400',
  }
})
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium border"
    :class="badge.badgeClass"
  >
    <span class="w-1.5 h-1.5 rounded-full" :class="badge.dotClass" />
    {{ badge.label }}
  </span>
</template>
