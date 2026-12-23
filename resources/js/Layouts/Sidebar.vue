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
  X,
} from 'lucide-vue-next'

defineProps({
  open: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['close'])

const { user, isAdmin } = useAuth()
const page = usePage()

const isUser = computed(() => user.value?.role === 'user' || isAdmin.value)
const isClerk = computed(() => user.value?.role === 'clerk' || isAdmin.value)
const canBackup = computed(() => ['admin', 'clerk'].includes(user.value?.role))
const pendingCount = computed(() => page.props.pendingCount ?? 0)

const currentUrl = computed(() => page.url)

const isActive = (prefix) => currentUrl.value.startsWith(prefix)

const handleBrandClick = () => {
  emit('close')
  router.visit(route('dashboard'))
}
</script>

<template>
  <!-- Mobile Backdrop -->
  <div
    v-if="open"
    @click="emit('close')"
    class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-40 lg:hidden print:hidden"
  />

  <aside
    class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 text-slate-300 min-h-screen flex flex-col border-r border-slate-800 shrink-0 transform transition-transform duration-200 ease-out lg:static lg:translate-x-0 print:hidden"
    :class="open ? 'translate-x-0' : '-translate-x-full'"
  >
    <!-- Brand -->
    <div class="h-16 px-5 flex items-center justify-between border-b border-slate-800">
      <button
        type="button"
        @click="handleBrandClick"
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

      <button
        type="button"
        @click="emit('close')"
        class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 lg:hidden"
        aria-label="ปิดเมนู"
      >
        <X class="w-5 h-5" />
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
              @click="emit('close')"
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
              @click="emit('close')"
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
              @click="emit('close')"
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
              @click="emit('close')"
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
              @click="emit('close')"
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
              @click="emit('close')"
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
              @click="emit('close')"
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
              @click="emit('close')"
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
