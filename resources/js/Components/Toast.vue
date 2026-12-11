<script setup>
import { usePage } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import { CheckCircle2, AlertCircle, X } from 'lucide-vue-next'

const page = usePage()
const visible = ref(false)
const message = ref('')
const type = ref('success')

let timer = null

const flash = computed(() => page.props.flash || {})

watch(
  flash,
  (val) => {
    if (val?.success) {
      type.value = 'success'
      message.value = val.success
      showToast()
    } else if (val?.error) {
      type.value = 'error'
      message.value = val.error
      showToast()
    }
  },
  { deep: true, immediate: true }
)

function showToast() {
  visible.value = true
  if (timer) clearTimeout(timer)
  timer = setTimeout(() => {
    visible.value = false
  }, 4000)
}
</script>

<template>
  <Transition
    enter-active-class="transition ease-out duration-200"
    enter-from-class="opacity-0 translate-y-2"
    enter-to-class="opacity-100 translate-y-0"
    leave-active-class="transition ease-in duration-150"
    leave-from-class="opacity-100 translate-y-0"
    leave-to-class="opacity-0 translate-y-2"
  >
    <div
      v-if="visible"
      class="fixed bottom-5 right-5 z-50 flex items-center gap-3 px-4 py-3 rounded-xl shadow-lg border max-w-sm"
      :class="
        type === 'success'
          ? 'bg-white border-emerald-200 text-slate-800'
          : 'bg-white border-red-200 text-slate-800'
      "
    >
      <CheckCircle2 v-if="type === 'success'" class="w-5 h-5 text-emerald-500 shrink-0" />
      <AlertCircle v-else class="w-5 h-5 text-red-500 shrink-0" />

      <p class="text-sm font-medium flex-1">{{ message }}</p>

      <button
        type="button"
        @click="visible = false"
        class="text-slate-400 hover:text-slate-600"
      >
        <X class="w-4 h-4" />
      </button>
    </div>
  </Transition>
</template>
