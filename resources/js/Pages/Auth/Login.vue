<script setup>
import Checkbox from '@/Components/Checkbox.vue'
import GuestLayout from '@/Layouts/GuestLayout.vue'
import InputError from '@/Components/InputError.vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { Mail, Lock, Eye, EyeOff, LogIn, Loader2, AlertCircle, CheckCircle2 } from 'lucide-vue-next'

defineProps({
  canResetPassword: {
    type: Boolean,
  },
  status: {
    type: String,
  },
})

const page = usePage()
const flashError = computed(() => page.props.flash?.error)
const showPassword = ref(false)

const form = useForm({
  email: '',
  password: '',
  remember: false,
})

const submit = () => {
  form.post(route('login'), {
    onFinish: () => form.reset('password'),
  })
}
</script>

<template>
  <GuestLayout>
    <Head title="เข้าสู่ระบบ" />

    <!-- Status / Flash Alerts -->
    <div
      v-if="status"
      class="mb-5 flex items-center gap-2.5 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm"
    >
      <CheckCircle2 class="w-4 h-4 shrink-0" />
      <span>{{ status }}</span>
    </div>

    <div
      v-if="flashError"
      class="mb-5 flex items-center gap-2.5 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm"
    >
      <AlertCircle class="w-4 h-4 shrink-0" />
      <span>{{ flashError }}</span>
    </div>

    <form @submit.prevent="submit" class="space-y-5">
      <!-- Email -->
      <div>
        <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">
          อีเมลผู้ใช้งาน
        </label>
        <div class="relative">
          <Mail class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input
            id="email"
            type="email"
            v-model="form.email"
            required
            autofocus
            autocomplete="username"
            placeholder="name@cad.go.th"
            class="w-full pl-10 pr-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition"
          />
        </div>
        <InputError class="mt-1.5" :message="form.errors.email" />
      </div>

      <!-- Password -->
      <div>
        <div class="flex items-center justify-between mb-1.5">
          <label for="password" class="block text-sm font-medium text-slate-700">
            รหัสผ่าน
          </label>
          <Link
            v-if="canResetPassword"
            :href="route('password.request')"
            class="text-xs font-medium text-indigo-600 hover:text-indigo-800 hover:underline"
          >
            ลืมรหัสผ่าน?
          </Link>
        </div>

        <div class="relative">
          <Lock class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input
            id="password"
            :type="showPassword ? 'text' : 'password'"
            v-model="form.password"
            required
            autocomplete="current-password"
            placeholder="••••••••"
            class="w-full pl-10 pr-10 py-2.5 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition"
          />
          <button
            type="button"
            @click="showPassword = !showPassword"
            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none"
            :title="showPassword ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน'"
          >
            <EyeOff v-if="showPassword" class="w-4 h-4" />
            <Eye v-else class="w-4 h-4" />
          </button>
        </div>
        <InputError class="mt-1.5" :message="form.errors.password" />
      </div>

      <!-- Remember -->
      <div class="flex items-center justify-between text-sm">
        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
          <Checkbox name="remember" v-model:checked="form.remember" />
          <span class="text-slate-600">จดจำการเข้าสู่ระบบ</span>
        </label>
      </div>

      <!-- Submit -->
      <button
        type="submit"
        :disabled="form.processing"
        class="w-full inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-indigo-600 text-white text-sm font-semibold shadow-md shadow-indigo-600/20 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 disabled:opacity-60 transition"
      >
        <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" />
        <LogIn v-else class="w-4 h-4" />
        <span>{{ form.processing ? 'กำลังเข้าสู่ระบบ...' : 'เข้าสู่ระบบ' }}</span>
      </button>
    </form>
  </GuestLayout>
</template>
