<script setup>
import { Link, usePage, router } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { Bell, CheckCheck, LogOut, Menu, UserCircle2 } from 'lucide-vue-next'

const emit = defineEmits(['toggle-sidebar'])

const page = usePage()

const user = computed(() => page.props.auth?.user)
const notifications = computed(() => page.props.notifications || [])
const unreadCount = computed(() => page.props.unreadNotificationsCount ?? 0)

const open = ref(false)
const dropdownRef = ref(null)

const roleLabel = computed(() => {
  const map = {
    admin: 'ผู้ดูแลระบบ',
    clerk: 'ธุรการ',
    director: 'ผู้อำนวยการ',
    user: 'ผู้ใช้งาน',
  }
  return map[user.value?.role] ?? user.value?.role
})

const handleClickOutside = (e) => {
  if (open.value && dropdownRef.value && !dropdownRef.value.contains(e.target)) {
    open.value = false
  }
}

const handleKeyDown = (e) => {
  if (e.key === 'Escape' && open.value) {
    open.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
  document.addEventListener('keydown', handleKeyDown)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
  document.removeEventListener('keydown', handleKeyDown)
})

function logout() {
  router.post(route('logout'))
}

function markAsRead(notification) {
  router.post(
    route('notifications.read', notification.id),
    {},
    {
      preserveScroll: true,
      onSuccess: () => {
        open.value = false
        if (notification.data?.url) {
          router.visit(notification.data.url)
        }
      },
    }
  )
}

function markAllRead() {
  router.post(
    route('notifications.readAll'),
    {},
    {
      preserveScroll: true,
    }
  )
}
</script>

<template>
  <header class="h-16 bg-white/90 backdrop-blur border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 sticky top-0 z-30 print:hidden">
    <div class="flex items-center gap-3">
      <button
        type="button"
        @click="emit('toggle-sidebar')"
        class="p-2 -ml-1 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 lg:hidden focus:outline-none"
        aria-label="เปิดเมนู"
      >
        <Menu class="w-5 h-5" />
      </button>

      <h1 class="font-semibold text-slate-800 text-sm sm:text-base truncate">
        ระบบงานสารบรรณอัจฉริยะ
      </h1>
    </div>

    <div class="flex items-center gap-3 sm:gap-4" v-if="user">
      <!-- Notification Bell -->
      <div class="relative" ref="dropdownRef">
        <button
          type="button"
          @click.stop="open = !open"
          class="relative p-2 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition focus:outline-none"
          aria-label="การแจ้งเตือน"
        >
          <Bell class="w-5 h-5" />
          <span
            v-if="unreadCount > 0"
            class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-rose-500 text-white text-[11px] font-semibold rounded-full flex items-center justify-center"
          >
            {{ unreadCount > 99 ? '99+' : unreadCount }}
          </span>
        </button>

        <!-- Dropdown -->
        <div
          v-if="open"
          class="absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] bg-white border border-slate-200 rounded-xl shadow-lg z-50 overflow-hidden"
        >
          <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <span class="font-semibold text-sm text-slate-800">
              การแจ้งเตือน
              <span v-if="unreadCount > 0" class="text-xs font-normal text-slate-500">({{ unreadCount }} ยังไม่อ่าน)</span>
            </span>
            <button
              v-if="unreadCount > 0"
              type="button"
              @click="markAllRead"
              class="text-xs text-indigo-600 hover:text-indigo-800 inline-flex items-center gap-1"
            >
              <CheckCheck class="w-3.5 h-3.5" />
              อ่านทั้งหมด
            </button>
          </div>

          <div v-if="notifications.length" class="max-h-80 overflow-y-auto divide-y divide-slate-100">
            <div
              v-for="n in notifications"
              :key="n.id"
              @click="markAsRead(n)"
              class="px-4 py-3 cursor-pointer hover:bg-slate-50 transition"
              :class="!n.read_at ? 'bg-indigo-50/60' : ''"
            >
              <div class="font-medium text-sm text-slate-800">
                {{ n.title }}
              </div>
              <div class="text-xs text-slate-600 mt-0.5">
                {{ n.message }}
              </div>
              <div class="text-[11px] text-slate-400 mt-1">
                {{ n.created_at }}
              </div>
            </div>
          </div>

          <div v-else class="px-4 py-6 text-sm text-slate-500 text-center">
            ไม่มีการแจ้งเตือน
          </div>
        </div>
      </div>

      <div class="h-6 w-px bg-slate-200" />

      <!-- User Profile / Change Password -->
      <Link
        :href="route('profile.edit')"
        class="flex items-center gap-2.5 px-2 py-1 rounded-lg hover:bg-slate-100 transition"
        title="ข้อมูลส่วนตัวและเปลี่ยนรหัสผ่าน"
      >
        <UserCircle2 class="w-7 h-7 text-slate-400 shrink-0" />
        <div class="leading-tight hidden sm:block text-left">
          <div class="text-sm font-medium text-slate-800">{{ user.name }}</div>
          <div class="text-[11px] text-slate-500">{{ roleLabel }}</div>
        </div>
      </Link>

      <!-- Logout -->
      <button
        type="button"
        @click="logout"
        class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 transition"
      >
        <LogOut class="w-4 h-4" />
        <span class="hidden sm:inline">ออกจากระบบ</span>
      </button>
    </div>
  </header>
</template>
