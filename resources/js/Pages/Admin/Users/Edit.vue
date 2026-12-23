<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { useForm, Link, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { ArrowLeft, UserCog, Eye, EyeOff, Save } from 'lucide-vue-next'

const props = defineProps({
  user: Object,
  roles: {
    type: Array,
    default: () => ['user', 'clerk', 'director', 'admin'],
  },
  departments: {
    type: Array,
    default: () => [],
  },
})

const page = usePage()
const isSelf = computed(() => page.props.auth?.user?.id === props.user.id)
const showPassword = ref(false)

const roleLabels = {
  user: 'ผู้ใช้งานทั่วไป (User)',
  clerk: 'เจ้าหน้าที่ธุรการ (Clerk)',
  director: 'ผู้อำนวยการ (Director)',
  admin: 'ผู้ดูแลระบบ (Admin)',
}

const form = useForm({
  name: props.user.name,
  email: props.user.email,
  role: props.user.role,
  department_id: props.user.department_id ?? '',
  status: props.user.status,
  password: '',
  password_confirmation: '',
})

const submit = () => {
  form.put(route('admin.users.update', props.user.id), {
    preserveScroll: true,
  })
}
</script>

<template>
  <AppLayout title="แก้ไขข้อมูลบุคลากร">
    <div class="max-w-2xl mx-auto space-y-5">
      <div>
        <Link
          :href="route('admin.users.index')"
          class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-800 transition"
        >
          <ArrowLeft class="w-4 h-4" />
          กลับหน้ารายชื่อบุคลากร
        </Link>
      </div>

      <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
        <!-- Header -->
        <div class="px-6 py-5 border-b border-slate-100 flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
            <UserCog class="w-5 h-5" />
          </div>
          <div>
            <h1 class="text-lg font-bold text-slate-900">แก้ไขข้อมูลบุคลากร</h1>
            <p class="text-xs text-slate-500">ปรับปรุงชื่อ หน่วยงาน สิทธิ์การใช้งาน สถานะ หรือรีเซ็ตรหัสผ่าน</p>
          </div>
        </div>

        <!-- Form -->
        <form @submit.prevent="submit" class="p-6 space-y-5">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">ชื่อ-สกุล</label>
            <input
              v-model="form.name"
              type="text"
              class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
            />
            <p v-if="form.errors.name" class="text-xs text-rose-600 mt-1">{{ form.errors.name }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">อีเมล</label>
            <input
              v-model="form.email"
              type="email"
              class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
            />
            <p v-if="form.errors.email" class="text-xs text-rose-600 mt-1">{{ form.errors.email }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">หน่วยงาน / กลุ่มงาน</label>
            <select
              v-model="form.department_id"
              class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
            >
              <option value="">-- ไม่ระบุหน่วยงาน --</option>
              <option v-for="dept in departments" :key="dept.id" :value="dept.id">
                {{ dept.name }}
              </option>
            </select>
            <p v-if="form.errors.department_id" class="text-xs text-rose-600 mt-1">{{ form.errors.department_id }}</p>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1.5">สิทธิ์การใช้งาน</label>
              <select
                v-model="form.role"
                :disabled="isSelf"
                class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 disabled:bg-slate-100 disabled:text-slate-500"
              >
                <option v-for="role in roles" :key="role" :value="role">
                  {{ roleLabels[role] ?? role }}
                </option>
              </select>
              <p v-if="isSelf" class="text-[11px] text-slate-400 mt-1">ไม่สามารถเปลี่ยนสิทธิ์ของบัญชีตนเองได้</p>
              <p v-if="form.errors.role" class="text-xs text-rose-600 mt-1">{{ form.errors.role }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1.5">สถานะผู้ใช้งาน</label>
              <select
                v-model="form.status"
                :disabled="isSelf"
                class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 disabled:bg-slate-100 disabled:text-slate-500"
              >
                <option value="active">ใช้งาน</option>
                <option value="inactive">ปิดการใช้งาน</option>
              </select>
              <p v-if="isSelf" class="text-[11px] text-slate-400 mt-1">ไม่สามารถปิดบัญชีของตนเองได้</p>
              <p v-if="form.errors.status" class="text-xs text-rose-600 mt-1">{{ form.errors.status }}</p>
            </div>
          </div>

          <!-- Optional Password Reset -->
          <div class="pt-4 border-t border-slate-100 space-y-4">
            <p class="text-xs text-slate-500">
              รีเซ็ตรหัสผ่าน (เว้นว่างไว้หากไม่ต้องการเปลี่ยนรหัสผ่าน)
            </p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">รหัสผ่านใหม่</label>
                <div class="relative">
                  <input
                    v-model="form.password"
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
                <p v-if="form.errors.password" class="text-xs text-rose-600 mt-1">{{ form.errors.password }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">ยืนยันรหัสผ่านใหม่</label>
                <input
                  v-model="form.password_confirmation"
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="new-password"
                  class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
                />
              </div>
            </div>
          </div>

          <div class="flex justify-end gap-2.5 pt-4 border-t border-slate-100">
            <Link
              :href="route('admin.users.index')"
              class="px-4 py-2.5 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition"
            >
              ยกเลิก
            </Link>

            <button
              type="submit"
              :disabled="form.processing"
              class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 disabled:opacity-50 shadow-sm transition"
            >
              <Save class="w-4 h-4" />
              {{ form.processing ? 'กำลังบันทึก...' : 'บันทึกการแก้ไข' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppLayout>
</template>
