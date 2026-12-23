<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { useForm, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { UserCircle2, Lock, Save, Eye, EyeOff } from 'lucide-vue-next'

const page = usePage()
const user = computed(() => page.props.auth?.user)
const showPassword = ref(false)

const profileForm = useForm({
  name: user.value?.name ?? '',
  email: user.value?.email ?? '',
})

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
})

const updateProfile = () => {
  profileForm.patch(route('profile.update'), {
    preserveScroll: true,
  })
}

const updatePassword = () => {
  passwordForm.put(route('password.update'), {
    preserveScroll: true,
    onSuccess: () => passwordForm.reset(),
  })
}
</script>

<template>
  <AppLayout title="ข้อมูลส่วนตัว">
    <div class="max-w-3xl mx-auto space-y-6">
      <!-- Header -->
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
          <UserCircle2 class="w-5 h-5" />
        </div>
        <div>
          <h1 class="text-2xl font-bold text-slate-900">ข้อมูลส่วนตัวและความปลอดภัย</h1>
          <p class="text-sm text-slate-500">ปรับปรุงชื่อ-สกุล อีเมล และเปลี่ยนรหัสผ่านของคุณ</p>
        </div>
      </div>

      <!-- Profile Information -->
      <form @submit.prevent="updateProfile" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4">
        <h2 class="font-semibold text-slate-900">ข้อมูลผู้ใช้งาน</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">ชื่อ-สกุล</label>
            <input
              v-model="profileForm.name"
              type="text"
              class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
            />
            <p v-if="profileForm.errors.name" class="text-xs text-rose-600 mt-1">{{ profileForm.errors.name }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">อีเมล</label>
            <input
              v-model="profileForm.email"
              type="email"
              class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
            />
            <p v-if="profileForm.errors.email" class="text-xs text-rose-600 mt-1">{{ profileForm.errors.email }}</p>
          </div>
        </div>

        <div class="flex justify-end pt-2">
          <button
            type="submit"
            :disabled="profileForm.processing"
            class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 disabled:opacity-50 shadow-sm transition"
          >
            <Save class="w-4 h-4" />
            {{ profileForm.processing ? 'กำลังบันทึก...' : 'บันทึกข้อมูล' }}
          </button>
        </div>
      </form>

      <!-- Change Password -->
      <form @submit.prevent="updatePassword" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4">
        <div class="flex items-center gap-2">
          <Lock class="w-4 h-4 text-slate-500" />
          <h2 class="font-semibold text-slate-900">เปลี่ยนรหัสผ่าน</h2>
        </div>

        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1.5">รหัสผ่านปัจจุบัน</label>
          <input
            v-model="passwordForm.current_password"
            :type="showPassword ? 'text' : 'password'"
            autocomplete="current-password"
            class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
          />
          <p v-if="passwordForm.errors.current_password" class="text-xs text-rose-600 mt-1">
            {{ passwordForm.errors.current_password }}
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">รหัสผ่านใหม่</label>
            <div class="relative">
              <input
                v-model="passwordForm.password"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="new-password"
                placeholder="อย่างน้อย 8 ตัวอักษร"
                class="w-full pl-3.5 pr-10 py-2.5 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
              >
                <EyeOff v-if="showPassword" class="w-4 h-4" />
                <Eye v-else class="w-4 h-4" />
              </button>
            </div>
            <p v-if="passwordForm.errors.password" class="text-xs text-rose-600 mt-1">
              {{ passwordForm.errors.password }}
            </p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">ยืนยันรหัสผ่านใหม่</label>
            <input
              v-model="passwordForm.password_confirmation"
              :type="showPassword ? 'text' : 'password'"
              autocomplete="new-password"
              class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
            />
          </div>
        </div>

        <div class="flex justify-end pt-2">
          <button
            type="submit"
            :disabled="passwordForm.processing"
            class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium text-white bg-slate-800 rounded-xl hover:bg-slate-900 disabled:opacity-50 shadow-sm transition"
          >
            <Lock class="w-4 h-4" />
            {{ passwordForm.processing ? 'กำลังอัปเดต...' : 'เปลี่ยนรหัสผ่าน' }}
          </button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>
