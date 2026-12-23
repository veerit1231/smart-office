<script setup>
import { ref } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import ConfirmModal from '@/Components/ConfirmModal.vue'
import { Building2, Plus, Pencil, Trash2, X } from 'lucide-vue-next'

defineProps({
  departments: Array,
})

const showModal = ref(false)
const editing = ref(null)
const deletingDept = ref(null)
const deleting = ref(false)

const form = useForm({
  name: '',
  code: '',
  is_active: true,
})

function openCreate() {
  editing.value = null
  form.reset()
  form.clearErrors()
  showModal.value = true
}

function openEdit(dept) {
  editing.value = dept
  form.name = dept.name
  form.code = dept.code ?? ''
  form.is_active = Boolean(dept.is_active)
  form.clearErrors()
  showModal.value = true
}

function submit() {
  if (editing.value) {
    form.put(route('departments.update', editing.value.id), {
      preserveScroll: true,
      onSuccess: () => (showModal.value = false),
    })
  } else {
    form.post(route('departments.store'), {
      preserveScroll: true,
      onSuccess: () => (showModal.value = false),
    })
  }
}

function hasRelations(dept) {
  return (dept.documents_count ?? 0) > 0 || (dept.users_count ?? 0) > 0
}

function askDelete(dept) {
  deletingDept.value = dept
}

function confirmDelete() {
  if (!deletingDept.value || deleting.value) return
  deleting.value = true
  router.delete(route('departments.destroy', deletingDept.value.id), {
    preserveScroll: true,
    onFinish: () => {
      deleting.value = false
      deletingDept.value = null
    },
  })
}
</script>

<template>
  <AppLayout title="หน่วยงาน">
    <div class="max-w-5xl mx-auto space-y-6">
      <!-- Header -->
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <Building2 class="w-5 h-5" />
          </div>
          <div>
            <h1 class="text-2xl font-bold text-slate-900">หน่วยงาน</h1>
            <p class="text-sm text-slate-500">จัดการกลุ่มงาน/หน่วยงานภายในองค์กร</p>
          </div>
        </div>

        <button
          type="button"
          class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-xl hover:bg-indigo-700 shadow-sm transition"
          @click="openCreate"
        >
          <Plus class="w-4 h-4" />
          เพิ่มหน่วยงาน
        </button>
      </div>

      <!-- Table -->
      <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs uppercase tracking-wider">
              <tr>
                <th class="px-5 py-3.5 text-left font-semibold">ชื่อหน่วยงาน</th>
                <th class="px-5 py-3.5 text-left w-28 font-semibold">รหัส</th>
                <th class="px-5 py-3.5 text-center w-28 font-semibold">เอกสาร</th>
                <th class="px-5 py-3.5 text-center w-28 font-semibold">บุคลากร</th>
                <th class="px-5 py-3.5 text-center w-28 font-semibold">สถานะ</th>
                <th class="px-5 py-3.5 text-right w-40 font-semibold">จัดการ</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr
                v-for="dept in departments"
                :key="dept.id"
                class="hover:bg-slate-50/80 transition"
              >
                <td class="px-5 py-3.5 font-medium text-slate-900">
                  {{ dept.name }}
                </td>

                <td class="px-5 py-3.5 text-slate-600 font-mono text-xs">
                  {{ dept.code || '-' }}
                </td>

                <td class="px-5 py-3.5 text-center text-slate-600">
                  {{ dept.documents_count ?? 0 }}
                </td>

                <td class="px-5 py-3.5 text-center text-slate-600">
                  {{ dept.users_count ?? 0 }}
                </td>

                <td class="px-5 py-3.5 text-center">
                  <span
                    class="inline-flex px-2.5 py-0.5 text-xs font-medium rounded-full border"
                    :class="dept.is_active
                      ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                      : 'bg-slate-100 text-slate-500 border-slate-200'"
                  >
                    {{ dept.is_active ? 'ใช้งาน' : 'ปิดใช้งาน' }}
                  </span>
                </td>

                <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition"
                    @click="openEdit(dept)"
                  >
                    <Pencil class="w-3.5 h-3.5" />
                    แก้ไข
                  </button>

                  <button
                    type="button"
                    :disabled="hasRelations(dept)"
                    :title="hasRelations(dept) ? 'มีเอกสารหรือบุคลากรผูกอยู่ กรุณาแก้ไขเป็นปิดใช้งานแทน' : 'ลบหน่วยงาน'"
                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg transition"
                    :class="hasRelations(dept)
                      ? 'text-slate-400 bg-slate-100 cursor-not-allowed'
                      : 'text-rose-600 bg-rose-50 hover:bg-rose-100'"
                    @click="!hasRelations(dept) && askDelete(dept)"
                  >
                    <Trash2 class="w-3.5 h-3.5" />
                    ลบ
                  </button>
                </td>
              </tr>

              <tr v-if="departments.length === 0">
                <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                  ยังไม่มีข้อมูลหน่วยงาน
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Create / Edit Modal -->
    <div
      v-if="showModal"
      class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white w-full max-w-md rounded-2xl shadow-xl border border-slate-200 p-6 space-y-4">
        <div class="flex items-center justify-between">
          <h2 class="text-lg font-bold text-slate-900">
            {{ editing ? 'แก้ไขหน่วยงาน' : 'เพิ่มหน่วยงาน' }}
          </h2>
          <button type="button" @click="showModal = false" class="text-slate-400 hover:text-slate-600">
            <X class="w-5 h-5" />
          </button>
        </div>

        <div class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">
              ชื่อหน่วยงาน <span class="text-rose-500">*</span>
            </label>
            <input
              v-model="form.name"
              class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
              placeholder="เช่น ฝ่ายเทคโนโลยีสารสนเทศ"
            />
            <div v-if="form.errors.name" class="text-rose-600 text-xs mt-1">
              {{ form.errors.name }}
            </div>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">
              รหัส
            </label>
            <input
              v-model="form.code"
              class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
              placeholder="เช่น IT"
            />
          </div>

          <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer select-none">
            <input type="checkbox" v-model="form.is_active" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
            <span>เปิดใช้งานหน่วยงานนี้</span>
          </label>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
          <button
            type="button"
            class="px-4 py-2 text-sm border border-slate-200 rounded-lg hover:bg-slate-50"
            @click="showModal = false"
          >
            ยกเลิก
          </button>
          <button
            type="button"
            class="px-4 py-2 text-sm bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 disabled:opacity-50"
            :disabled="form.processing"
            @click="submit"
          >
            {{ form.processing ? 'กำลังบันทึก...' : 'บันทึก' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Confirm Delete Modal -->
    <ConfirmModal
      :show="Boolean(deletingDept)"
      title="ยืนยันการลบหน่วยงาน"
      :message="deletingDept ? `ต้องการลบหน่วยงาน &quot;${deletingDept.name}&quot; ใช่หรือไม่?` : ''"
      confirm-text="ลบหน่วยงาน"
      danger
      :loading="deleting"
      @confirm="confirmDelete"
      @cancel="deletingDept = null"
    />
  </AppLayout>
</template>
