<script setup>
import { Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import Sidebar from '@/Layouts/Sidebar.vue'
import Topbar from '@/Layouts/Topbar.vue'
import Toast from '@/Components/Toast.vue'

defineProps({
  title: {
    type: String,
    default: '',
  },
})

const sidebarOpen = ref(false)
</script>

<template>
  <Head v-if="title" :title="title" />

  <div class="flex min-h-screen bg-slate-50 text-slate-800">
    <!-- Sidebar (Desktop + Mobile Drawer) -->
    <Sidebar :open="sidebarOpen" @close="sidebarOpen = false" />

    <!-- Main -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Topbar -->
      <Topbar @toggle-sidebar="sidebarOpen = !sidebarOpen" />

      <!-- Page Content -->
      <main class="flex-1 p-4 sm:p-6 overflow-y-auto">
        <slot />
      </main>
    </div>

    <!-- Global Flash Toast -->
    <Toast />
  </div>
</template>
