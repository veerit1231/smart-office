<script setup>
defineProps({
  summary: Object,
})
</script>

<template>
  <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-4 text-center">
      <div class="text-xs text-slate-500">ทั้งหมด</div>
      <div class="text-2xl font-bold text-slate-900 mt-1">{{ summary.total ?? 0 }}</div>
    </div>

    <div class="bg-purple-50/70 rounded-xl border border-purple-200/70 p-4 text-center">
      <div class="text-xs text-purple-700">รับภายนอก</div>
      <div class="text-2xl font-bold text-purple-900 mt-1">{{ summary.incoming ?? 0 }}</div>
    </div>

    <div class="bg-sky-50/70 rounded-xl border border-sky-200/70 p-4 text-center">
      <div class="text-xs text-sky-700">ภายใน</div>
      <div class="text-2xl font-bold text-sky-900 mt-1">{{ summary.internal ?? 0 }}</div>
    </div>

    <div class="bg-emerald-50/70 rounded-xl border border-emerald-200/70 p-4 text-center">
      <div class="text-xs text-emerald-700">อนุมัติ/แจกจ่าย</div>
      <div class="text-2xl font-bold text-emerald-900 mt-1">{{ summary.approved ?? 0 }}</div>
    </div>

    <div class="bg-amber-50/70 rounded-xl border border-amber-200/70 p-4 text-center">
      <div class="text-xs text-amber-700">รอดำเนินการ</div>
      <div class="text-2xl font-bold text-amber-900 mt-1">{{ summary.waiting ?? 0 }}</div>
    </div>

    <div class="bg-orange-50/70 rounded-xl border border-orange-200/70 p-4 text-center">
      <div class="text-xs text-orange-700">ตีกลับ</div>
      <div class="text-2xl font-bold text-orange-900 mt-1">{{ summary.rejected ?? 0 }}</div>
    </div>

    <div class="bg-rose-50/70 rounded-xl border border-rose-200/70 p-4 text-center">
      <div class="text-xs text-rose-700">ยกเลิก</div>
      <div class="text-2xl font-bold text-rose-900 mt-1">{{ summary.cancelled ?? 0 }}</div>
    </div>
  </div>
</template>
