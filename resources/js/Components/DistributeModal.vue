<script setup>
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { Search, Check, X } from 'lucide-vue-next'

const emit = defineEmits(['close'])

const props = defineProps({
  document: Object,
  users: {
    type: Array,
    default: () => [],
  },
})

const selectedUsers = ref([])
const remark = ref('')
const search = ref('')
const departmentFilter = ref('')
const errorMsg = ref('')
const loading = ref(false)

const alreadyDistributedIds = computed(() =>
  new Set((props.document?.distributions || []).map((d) => d.user_id))
)

const departmentOptions = computed(() => {
  const map = new Map()
  for (const u of props.users) {
    if (u.department) {
      map.set(u.department.id, u.department.name)
    }
  }
  return Array.from(map.entries()).map(([id, name]) => ({ id, name }))
})

const filteredUsers = computed(() => {
  const q = search.value.trim().toLowerCase()
  return props.users.filter((u) => {
    const matchSearch = !q || u.name?.toLowerCase().includes(q)
    const matchDept =
      !departmentFilter.value ||
      String(u.department_id) === String(departmentFilter.value)
    return matchSearch && matchDept
  })
})

const selectableFilteredIds = computed(() =>
  filteredUsers.value
    .filter((u) => !alreadyDistributedIds.value.has(u.id))
    .map((u) => u.id)
)

const selectAllFiltered = () => {
  const merged = new Set([...selectedUsers.value, ...selectableFilteredIds.value])
  selectedUsers.value = Array.from(merged)
  errorMsg.value = ''
}

const clearSelected = () => {
  selectedUsers.value = []
}

const submit = () => {
  if (loading.value) return
  errorMsg.value = ''

  if (selectedUsers.value.length === 0) {
    errorMsg.value = 'กรุณาเลือกผู้รับอย่างน้อย 1 คน'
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
      <div class="flex items-start justify-between gap-3">
        <div>
          <h3 class="text-lg font-bold text-slate-900">
            แจกจ่ายเอกสาร
          </h3>
          <p class="text-xs text-slate-500 mt-0.5 line-clamp-1">{{ document.title }}</p>
        </div>

        <button
          type="button"
          @click="emit('close')"
          class="text-slate-400 hover:text-slate-600"
        >
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Search & Department Filter -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        <div class="relative">
          <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
          <input
            v-model="search"
            type="text"
            placeholder="ค้นหาชื่อบุคลากร..."
            class="w-full pl-9 pr-3 py-2 text-sm border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
          />
        </div>

        <select
          v-if="departmentOptions.length"
          v-model="departmentFilter"
          class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
        >
          <option value="">ทุกหน่วยงาน</option>
          <option v-for="dept in departmentOptions" :key="dept.id" :value="dept.id">
            {{ dept.name }}
          </option>
        </select>
      </div>

      <!-- Quick Select Bar -->
      <div class="flex items-center justify-between text-xs text-slate-500">
        <span>เลือกแล้ว <strong class="text-indigo-600">{{ selectedUsers.length }}</strong> คน</span>
        <div class="flex items-center gap-3">
          <button
            type="button"
            @click="selectAllFiltered"
            class="text-indigo-600 hover:underline font-medium"
          >
            เลือกทั้งหมดที่แสดง
          </button>
          <button
            v-if="selectedUsers.length > 0"
            type="button"
            @click="clearSelected"
            class="text-slate-500 hover:text-rose-600 hover:underline"
          >
            ล้างที่เลือก
          </button>
        </div>
      </div>

      <!-- User List -->
      <div class="max-h-60 overflow-y-auto border border-slate-200 rounded-xl p-2 space-y-1">
        <label
          v-for="u in filteredUsers"
          :key="u.id"
          class="flex items-center justify-between gap-2 text-sm p-2 rounded-lg transition"
          :class="alreadyDistributedIds.has(u.id)
            ? 'bg-slate-50 text-slate-400 cursor-not-allowed'
            : 'text-slate-700 cursor-pointer hover:bg-slate-50'"
        >
          <span class="flex items-center gap-2.5 min-w-0">
            <input
              type="checkbox"
              :value="u.id"
              v-model="selectedUsers"
              :disabled="alreadyDistributedIds.has(u.id)"
              @change="errorMsg = ''"
              class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 disabled:opacity-40"
            />
            <span class="truncate">{{ u.name }}</span>
            <span v-if="u.department?.name" class="text-[11px] text-slate-400 truncate">
              ({{ u.department.name }})
            </span>
          </span>

          <span
            v-if="alreadyDistributedIds.has(u.id)"
            class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-medium rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0"
          >
            <Check class="w-3 h-3" />
            แจกจ่ายแล้ว
          </span>
        </label>

        <div v-if="filteredUsers.length === 0" class="py-6 text-center text-xs text-slate-400">
          ไม่พบรายชื่อบุคลากร
        </div>
      </div>

      <p v-if="errorMsg" class="text-xs text-rose-600">
        {{ errorMsg }}
      </p>

      <textarea
        v-model="remark"
        rows="2"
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
          class="px-4 py-2 text-sm bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 disabled:opacity-50"
          :disabled="loading"
          @click="submit"
        >
          {{ loading ? 'กำลังแจกจ่าย...' : 'ยืนยันแจกจ่าย' }}
        </button>
      </div>
    </div>
  </div>
</template>
