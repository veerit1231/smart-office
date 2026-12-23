<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import ConfirmModal from '@/Components/ConfirmModal.vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import {
  Users,
  UserPlus,
  Search,
  Pencil,
  Power,
} from 'lucide-vue-next'

const props = defineProps({
  users: {
    type: Array,
    default: () => [],
  },
})

const page = usePage()
const currentUser = computed(() => page.props.auth?.user)

const search = ref('')
const roleFilter = ref('')
const statusFilter = ref('')
const togglingUser = ref(null)
const toggling = ref(false)

const roleMeta = {
  admin: { label: 'ผู้ดูแลระบบ', cls: 'bg-rose-50 text-rose-700 border-rose-200' },
  clerk: { label: 'เจ้าหน้าที่ธุรการ', cls: 'bg-indigo-50 text-indigo-700 border-indigo-200' },
  director: { label: 'ผู้อำนวยการ', cls: 'bg-purple-50 text-purple-700 border-purple-200' },
  user: { label: 'ผู้ใช้งานทั่วไป', cls: 'bg-slate-100 text-slate-700 border-slate-200' },
}

const filteredUsers = computed(() => {
  const q = search.value.trim().toLowerCase()
  return props.users.filter((u) => {
    const matchSearch =
      !q ||
      u.name?.toLowerCase().includes(q) ||
      u.email?.toLowerCase().includes(q) ||
      u.department?.name?.toLowerCase().includes(q)
    const matchRole = !roleFilter.value || u.role === roleFilter.value
    const matchStatus = !statusFilter.value || u.status === statusFilter.value
    return matchSearch && matchRole && matchStatus
  })
})

const askToggleStatus = (user) => {
  togglingUser.value = user
}

const confirmToggleStatus = () => {
  if (!togglingUser.value || toggling.value) return
  toggling.value = true
  router.patch(
    route('admin.users.toggle-status', togglingUser.value.id),
    {},
    {
      preserveScroll: true,
      onFinish: () => {
        toggling.value = false
        togglingUser.value = null
      },
    }
  )
}
</script>

<template>
  <AppLayout title="จัดการบุคลากร">
    <div class="max-w-6xl mx-auto space-y-6">
      <!-- Header -->
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <Users class="w-5 h-5" />
          </div>
          <div>
            <h1 class="text-2xl font-bold text-slate-900">จัดการบุคลากร</h1>
            <p class="text-sm text-slate-500">
              รายชื่อผู้ใช้งานทั้งหมด {{ users.length }} บัญชี · กำหนดหน่วยงาน สิทธิ์ และเปิด/ปิดการใช้งาน
            </p>
          </div>
        </div>

        <Link
          :href="route('admin.users.create')"
          class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-xl hover:bg-indigo-700 shadow-sm transition"
        >
          <UserPlus class="w-4 h-4" />
          เพิ่มผู้ใช้งาน
        </Link>
      </div>

      <!-- Filter Bar -->
      <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-4 grid grid-cols-1 md:grid-cols-4 gap-3">
        <div class="relative md:col-span-2">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input
            v-model="search"
            type="text"
            placeholder="ค้นหาชื่อ-สกุล อีเมล หรือหน่วยงาน..."
            class="w-full pl-10 pr-3.5 py-2 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
          />
        </div>

        <select
          v-model="roleFilter"
          class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-xl bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
        >
          <option value="">ทุกสิทธิ์การใช้งาน</option>
          <option value="admin">ผู้ดูแลระบบ</option>
          <option value="clerk">เจ้าหน้าที่ธุรการ</option>
          <option value="director">ผู้อำนวยการ</option>
          <option value="user">ผู้ใช้งานทั่วไป</option>
        </select>

        <select
          v-model="statusFilter"
          class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-xl bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
        >
          <option value="">ทุกสถานะ</option>
          <option value="active">ใช้งาน</option>
          <option value="inactive">ปิดใช้งาน</option>
        </select>
      </div>

      <!-- Table Card -->
      <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs uppercase tracking-wider">
              <tr>
                <th class="px-5 py-3.5 text-left font-semibold">ชื่อ-สกุล</th>
                <th class="px-5 py-3.5 text-left font-semibold">อีเมล</th>
                <th class="px-5 py-3.5 text-left font-semibold">หน่วยงาน</th>
                <th class="px-5 py-3.5 text-center font-semibold">สิทธิ์</th>
                <th class="px-5 py-3.5 text-center font-semibold">สถานะ</th>
                <th class="px-5 py-3.5 text-right font-semibold">จัดการ</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
              <tr
                v-for="u in filteredUsers"
                :key="u.id"
                class="hover:bg-slate-50/80 transition"
              >
                <td class="px-5 py-3.5 font-medium text-slate-900">
                  {{ u.name }}
                  <span
                    v-if="currentUser?.id === u.id"
                    class="ml-1.5 px-2 py-0.5 text-[10px] font-semibold bg-indigo-50 text-indigo-600 rounded-full"
                  >
                    คุณ
                  </span>
                </td>

                <td class="px-5 py-3.5 text-slate-600 font-mono text-xs">
                  {{ u.email }}
                </td>

                <td class="px-5 py-3.5 text-slate-600">
                  {{ u.department?.name || '-' }}
                </td>

                <td class="px-5 py-3.5 text-center">
                  <span
                    class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium border"
                    :class="roleMeta[u.role]?.cls ?? 'bg-slate-100 text-slate-700 border-slate-200'"
                  >
                    {{ roleMeta[u.role]?.label ?? u.role }}
                  </span>
                </td>

                <td class="px-5 py-3.5 text-center">
                  <span
                    class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium border"
                    :class="u.status === 'active'
                      ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                      : 'bg-rose-50 text-rose-700 border-rose-200'"
                  >
                    {{ u.status === 'active' ? 'ใช้งาน' : 'ปิดใช้งาน' }}
                  </span>
                </td>

                <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                  <Link
                    :href="route('admin.users.edit', u.id)"
                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition"
                  >
                    <Pencil class="w-3.5 h-3.5" />
                    แก้ไข
                  </Link>

                  <button
                    v-if="currentUser?.id !== u.id"
                    type="button"
                    @click="askToggleStatus(u)"
                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg transition"
                    :class="u.status === 'active'
                      ? 'text-rose-600 bg-rose-50 hover:bg-rose-100'
                      : 'text-emerald-600 bg-emerald-50 hover:bg-emerald-100'"
                  >
                    <Power class="w-3.5 h-3.5" />
                    {{ u.status === 'active' ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }}
                  </button>
                </td>
              </tr>

              <tr v-if="filteredUsers.length === 0">
                <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                  ไม่พบข้อมูลบุคลากรที่ตรงกับเงื่อนไข
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <ConfirmModal
      :show="Boolean(togglingUser)"
      :title="togglingUser?.status === 'active' ? 'ยืนยันการปิดการใช้งานบัญชี' : 'ยืนยันการเปิดการใช้งานบัญชี'"
      :message="togglingUser
        ? `ต้องการ${togglingUser.status === 'active' ? 'ปิดการใช้งาน' : 'เปิดการใช้งาน'}บัญชี &quot;${togglingUser.name}&quot; หรือไม่?`
        : ''"
      :confirm-text="togglingUser?.status === 'active' ? 'ปิดใช้งาน' : 'เปิดใช้งาน'"
      :danger="togglingUser?.status === 'active'"
      :loading="toggling"
      @confirm="confirmToggleStatus"
      @cancel="togglingUser = null"
    />
  </AppLayout>
</template>
