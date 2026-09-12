<template>
  <div class="relative min-h-screen bg-slate-100">
    <!-- subtle ambient background -->
    <div class="pointer-events-none absolute inset-0 overflow-hidden">
      <div class="blob blob-a"></div>
      <div class="blob blob-b"></div>
    </div>

    <div class="relative z-10 flex min-h-screen flex-col items-center px-4 py-8">
      <!-- Compact centered box (fixed 400px, never fullscreen) -->
      <div class="my-auto w-full max-w-[45%] min-w-[20rem]">
        <div class="mb-4 flex items-center justify-center gap-2.5">
          <AppLogo size="sm" />
          <span class="text-base font-bold tracking-tight text-slate-800">DormPay</span>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-900/[0.06]">
          <router-view />
        </div>

        <p class="mt-4 text-center text-[11px] text-slate-400">
          &copy; {{ year }} DormPay &middot; Phnom Penh, Cambodia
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
  filter: blur(90px);
}
.blob-a {
  width: 360px; height: 360px; top: -120px; left: -110px; opacity: .45;
  background: radial-gradient(circle, #bfdbfe, transparent 70%);
}
.blob-b {
  width: 320px; height: 320px; bottom: -120px; right: -90px; opacity: .4;
  background: radial-gradient(circle, #ddd6fe, transparent 70%);
}
</style>