<script setup>
import { Link, router, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import useAuth from '@/composables/useAuth'
import {
  LayoutDashboard,
  FileText,
  FilePlus2,
  Inbox,
  Clock,
  BarChart3,
  Users,
  Building2,
  HardDriveDownload,
  ShieldCheck,
} from 'lucide-vue-next'

const { user, isAdmin } = useAuth()
const page = usePage()

const isUser = computed(() => user.value?.role === 'user' || isAdmin.value)
const isClerk = computed(() => user.value?.role === 'clerk' || isAdmin.value)
const canBackup = computed(() => ['admin', 'clerk'].includes(user.value?.role))
const pendingCount = computed(() => page.props.pendingCount ?? 0)

const currentUrl = computed(() => page.url)

const isActive = (prefix) => currentUrl.value.startsWith(prefix)
</script>

<template>
  <aside class="w-64 bg-slate-900 text-slate-300 min-h-screen flex flex-col border-r border-slate-800 shrink-0">
    <!-- Brand -->
    <div class="h-16 px-5 flex items-center border-b border-slate-800">
      <button
        type="button"
        @click="router.visit(route('documents.index'))"
        class="flex items-center gap-3 text-left hover:opacity-90 focus:outline-none"
      >
        <div class="w-9 h-9 rounded-lg bg-indigo-600 flex items-center justify-center text-white shadow-sm">
          <ShieldCheck class="w-5 h-5" />
        </div>
        <div>
          <div class="font-bold text-base text-white leading-tight">Smart Office</div>
          <div class="text-[11px] text-slate-400">@StsTak</div>
        </div>
      </button>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 p-3 space-y-6 overflow-y-auto text-sm">
      <!-- งานสารบรรณ -->
      <div>
        <div class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
          งานสารบรรณ
        </div>
        <ul class="space-y-1">
          <li>
            <Link
              :href="route('dashboard')"
              class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg transition"
              :class="isActive('/dashboard')
                ? 'bg-indigo-600/20 text-indigo-300 font-medium'
                : 'hover:bg-slate-800/80 hover:text-white'"
            >
              <LayoutDashboard class="w-4 h-4 shrink-0" />
              <span>แดชบอร์ด</span>
            </Link>
          </li>

          <li>
            <Link
              :href="route('documents.index')"
              class="flex items-center justify-between px-3 py-2.5 rounded-lg transition"
              :class="isActive('/documents/index') || currentUrl === '/documents'
                ? 'bg-indigo-600/20 text-indigo-300 font-medium'
                : 'hover:bg-slate-800/80 hover:text-white'"
            >
              <span class="flex items-center gap-2.5">
                <Clock class="w-4 h-4 shrink-0" />
                <span>รายการเอกสาร</span>
              </span>
              <span
                v-if="pendingCount > 0"
                class="px-2 py-0.5 text-xs font-semibold rounded-full bg-amber-500/20 text-amber-300"
              >
                {{ pendingCount }}
              </span>
            </Link>
          </li>

          <li v-if="isUser">
            <Link
              :href="route('documents.create')"
              class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg transition"
              :class="isActive('/documents/create')
                ? 'bg-indigo-600/20 text-indigo-300 font-medium'
                : 'hover:bg-slate-800/80 hover:text-white'"
            >
              <FilePlus2 class="w-4 h-4 shrink-0" />
              <span>สร้างเอกสารภายใน</span>
            </Link>
          </li>

          <li v-if="isClerk">
            <Link
              :href="route('documents.incoming.index')"
              class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg transition"
              :class="isActive('/documents/incoming')
                ? 'bg-indigo-600/20 text-indigo-300 font-medium'
                : 'hover:bg-slate-800/80 hover:text-white'"
            >
              <Inbox class="w-4 h-4 shrink-0" />
              <span>เอกสารรับภายนอก</span>
            </Link>
          </li>

          <li>
            <Link
              :href="route('reports.documents')"
              class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg transition"
              :class="isActive('/reports/documents')
                ? 'bg-indigo-600/20 text-indigo-300 font-medium'
                : 'hover:bg-slate-800/80 hover:text-white'"
            >
              <BarChart3 class="w-4 h-4 shrink-0" />
              <span>รายงานเอกสาร</span>
            </Link>
          </li>
        </ul>
      </div>

      <!-- จัดการระบบ & สำรองข้อมูล -->
      <div v-if="isAdmin || canBackup">
        <div class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
          จัดการระบบ
        </div>
        <ul class="space-y-1">
          <li v-if="isAdmin">
            <Link
              :href="route('admin.users.index')"
              class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg transition"
              :class="isActive('/admin/users')
                ? 'bg-indigo-600/20 text-indigo-300 font-medium'
                : 'hover:bg-slate-800/80 hover:text-white'"
            >
              <Users class="w-4 h-4 shrink-0" />
              <span>บุคลากร</span>
            </Link>
          </li>

          <li v-if="isAdmin">
            <Link
              :href="route('departments.index')"
              class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg transition"
              :class="isActive('/departments')
                ? 'bg-indigo-600/20 text-indigo-300 font-medium'
                : 'hover:bg-slate-800/80 hover:text-white'"
            >
              <Building2 class="w-4 h-4 shrink-0" />
              <span>หน่วยงาน</span>
            </Link>
          </li>

          <li v-if="canBackup">
            <Link
              :href="route('admin.backup.index')"
              class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg transition"
              :class="isActive('/admin/backup')
                ? 'bg-indigo-600/20 text-indigo-300 font-medium'
                : 'hover:bg-slate-800/80 hover:text-white'"
            >
              <HardDriveDownload class="w-4 h-4 shrink-0" />
              <span>สำรองข้อมูล (Backup)</span>
            </Link>
          </li>
        </ul>
      </div>
    </nav>

    <!-- Footer -->
    <div class="p-4 border-t border-slate-800 text-xs text-slate-500 flex items-center gap-2">
      <FileText class="w-3.5 h-3.5" />
      <span>ระบบสารบรรณอิเล็กทรอนิกส์</span>
    </div>
  </aside>
</template>
