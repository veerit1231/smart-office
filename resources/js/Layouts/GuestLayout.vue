<template>
  <div
    class="relative min-h-screen bg-cover bg-center flex items-center justify-center p-4"
    style="background-image: url('/background.png')"
  >
    <!-- Gradient Overlay -->
    <div class="absolute inset-0 bg-gradient-to-br from-slate-900/75 via-indigo-950/70 to-slate-900/80 backdrop-blur-[2px]" />

    <!-- Content -->
    <div class="relative z-10 w-full max-w-md space-y-5">
      <!-- Card -->
      <div class="bg-white/95 backdrop-blur-md shadow-2xl rounded-2xl border border-white/40 p-8">
        <!-- Logo & Title -->
        <div class="text-center mb-7">
          <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-indigo-50 border border-indigo-100 shadow-sm mb-4 p-2">
            <img src="/logo.png" alt="Smart Office" class="h-14 w-auto object-contain" />
          </div>
          <h1 class="text-2xl font-bold tracking-tight text-slate-900">
            Smart Office
          </h1>
          <p class="text-sm text-slate-500 mt-1">
            ระบบสารบรรณอิเล็กทรอนิกส์ · สำนักงานตรวจบัญชีสหกรณ์ตาก
          </p>
        </div>

        <slot />
      </div>

      <!-- Footer -->
      <p class="text-center text-xs text-slate-300/90">
        © {{ new Date().getFullYear() + 543 }} สำนักงานตรวจบัญชีสหกรณ์ตาก (สตส.ตาก)
      </p>
    </div>
  </div>
</template>
