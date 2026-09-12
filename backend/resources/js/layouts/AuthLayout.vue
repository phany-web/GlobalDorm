<template>
  <div class="relative min-h-screen overflow-x-hidden bg-gradient-to-br from-slate-50 via-white to-indigo-50">
    <!-- soft ambient background -->
    <div class="pointer-events-none absolute inset-0 overflow-hidden">
      <div class="blob blob-a"></div>
      <div class="blob blob-b"></div>
    </div>

    <div class="relative z-10 flex flex-col items-center justify-center px-4 py-10">
      <!-- Card: 45% of the viewport on desktop, full width on mobile -->
      <div class="my-auto w-full max-w-md lg:max-w-none lg:w-[45%] lg:min-w-[28rem]">
        <!-- Brand -->
        <div class="flex items-center justify-center gap-3 mb-6">
          <AppLogo size="md" />
          <div>
            <div class="text-lg font-bold text-slate-800 leading-tight tracking-tight">DormPay</div>
            <div class="text-[10px] uppercase tracking-[0.2em] text-slate-400">Student Housing</div>
          </div>
        </div>

        <!-- Card body -->
        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xl shadow-slate-900/[0.06] p-6 sm:p-8">
          <router-view />
        </div>

        <p class="mt-6 text-center text-[11px] text-slate-400">
          &copy; {{ year }} DormPay &middot; Phnom Penh, Cambodia &middot; USD / KHR
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import AppLogo from '../components/common/AppLogo.vue';

const year = new Date().getFullYear();
</script>

<style scoped>
.blob {
  position: absolute;
  border-radius: 9999px;
  filter: blur(80px);
}
.blob-a {
  width: 420px; height: 420px; top: -140px; left: -120px; opacity: .35;
  background: radial-gradient(circle, #a5b4fc, transparent 70%);
}
.blob-b {
  width: 380px; height: 380px; bottom: -140px; right: -100px; opacity: .3;
  background: radial-gradient(circle, #ddd6fe, transparent 70%);
}
</style>