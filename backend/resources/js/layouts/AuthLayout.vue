<template>
  <div class="auth-dark relative min-h-screen w-full overflow-hidden bg-[#070b1a] text-slate-200">
    <!-- Animated aurora background -->
    <div class="pointer-events-none absolute inset-0 overflow-hidden">
      <div class="orb orb-a"></div>
      <div class="orb orb-b"></div>
      <div class="orb orb-c"></div>
      <div class="absolute inset-0 bg-grid opacity-[0.06]"></div>
      <div class="absolute inset-0 bg-gradient-to-b from-transparent via-transparent to-[#070b1a]"></div>
    </div>

    <div class="relative z-10 mx-auto flex min-h-screen w-full max-w-7xl flex-col lg:flex-row lg:items-center lg:gap-14 px-5 py-10 sm:px-8 lg:px-12">
      <!-- Brand / marketing -->
      <div class="hidden lg:flex lg:flex-1 flex-col justify-center">
        <div class="flex items-center gap-3 mb-9">
          <AppLogo size="lg" class="glow" />
          <div>
            <div class="text-white text-xl font-bold tracking-tight">DormPay</div>
            <div class="text-[10px] uppercase tracking-[0.22em] text-indigo-300/70">Student Housing</div>
          </div>
        </div>

        <h1 class="text-[2.9rem] xl:text-5xl font-bold text-white leading-[1.08] tracking-tight">
          The <span class="gradient-text">smart way</span><br />to run your dormitory.
        </h1>

        <p class="mt-6 text-slate-400 max-w-md leading-relaxed text-[15px]">
          Beds, billing, payments and maintenance — unified in one modern platform built for Cambodian student housing.
        </p>

        <div class="mt-10 grid grid-cols-1 sm:grid-cols-2 gap-3 max-w-lg">
          <div v-for="f in features" :key="f.text" class="glass-chip">
            <span class="icon-badge"><AppIcon :name="f.icon" :size="13" /></span>
            <span class="text-[13px] text-slate-300">{{ f.text }}</span>
          </div>
        </div>

        <div class="mt-10 flex items-center gap-4 text-[11px] text-slate-500">
          <span class="flex items-center gap-1.5"><AppIcon name="MapPin" :size="11" /> Phnom Penh, Cambodia</span>
          <span class="dot"></span><span>USD / KHR</span>
          <span class="dot"></span><span>Asia/Phnom_Penh</span>
        </div>
      </div>

      <!-- Form card -->
      <div class="flex flex-1 items-center justify-center w-full">
        <div class="w-full max-w-md">
          <div class="lg:hidden text-center mb-7">
            <AppLogo size="lg" class="mx-auto mb-3 glow" />
            <h1 class="text-2xl font-bold text-white tracking-tight">DormPay</h1>
            <p class="text-sm text-slate-400 mt-0.5">Student Housing &amp; Payment Management</p>
          </div>

          <div class="glass-card p-6 sm:p-8 animate-fade-up">
            <router-view />
          </div>

          <p class="text-center text-[11px] text-slate-500 mt-6">&copy; {{ year }} DormPay &middot; All rights reserved</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import AppLogo from '../components/common/AppLogo.vue';
import AppIcon from '../components/common/AppIcon.vue';

const year = new Date().getFullYear();

const features = [
  { icon: 'BedDouble', text: 'Bed-level assignment' },
  { icon: 'Receipt', text: 'USD & KHR billing' },
  { icon: 'CreditCard', text: 'Payments & receipts' },
  { icon: 'Wrench', text: 'Maintenance tracking' },
  { icon: 'Bell', text: 'Instant notifications' },
  { icon: 'BarChart3', text: 'Reports & analytics' },
];
</script>

<style scoped>
.orb {
  position: absolute;
  border-radius: 9999px;
  filter: blur(90px);
}
.orb-a {
  width: 540px; height: 540px; top: -170px; left: -150px; opacity: .55;
  background: radial-gradient(circle, #6366f1, transparent 70%);
  animation: drift-a 20s ease-in-out infinite;
}
.orb-b {
  width: 480px; height: 480px; bottom: -190px; right: -130px; opacity: .5;
  background: radial-gradient(circle, #a855f7, transparent 70%);
  animation: drift-b 24s ease-in-out infinite;
}
.orb-c {
  width: 400px; height: 400px; top: 38%; left: 42%; opacity: .3;
  background: radial-gradient(circle, #06b6d4, transparent 70%);
  animation: drift-c 28s ease-in-out infinite;
}
@keyframes drift-a { 0%,100% { transform: translate(0,0) scale(1); } 50% { transform: translate(50px,40px) scale(1.12); } }
@keyframes drift-b { 0%,100% { transform: translate(0,0) scale(1); } 50% { transform: translate(-45px,-35px) scale(1.1); } }
@keyframes drift-c { 0%,100% { transform: translate(0,0) scale(1); } 50% { transform: translate(-30px,45px) scale(1.15); } }

.glass-card {
  background: rgba(255,255,255,.045);
  backdrop-filter: blur(22px);
  -webkit-backdrop-filter: blur(22px);
  border: 1px solid rgba(255,255,255,.09);
  border-radius: 24px;
  box-shadow: 0 24px 70px -24px rgba(99,102,241,.55), inset 0 1px 0 rgba(255,255,255,.06);
}
.glass-chip {
  display: flex; align-items: center; gap: .7rem;
  padding: .7rem .9rem; border-radius: 14px;
  background: rgba(255,255,255,.035);
  border: 1px solid rgba(255,255,255,.07);
  transition: border-color .2s, background .2s, transform .2s;
}
.glass-chip:hover { border-color: rgba(129,140,248,.4); background: rgba(99,102,241,.08); transform: translateY(-2px); }
.icon-badge {
  width: 30px; height: 30px; border-radius: 10px; flex-shrink: 0;
  display: inline-flex; align-items: center; justify-content: center;
  background: linear-gradient(135deg, #6366f1, #a855f7);
  color: #fff; box-shadow: 0 6px 16px -6px rgba(99,102,241,.9);
}
.gradient-text {
  background: linear-gradient(92deg, #818cf8, #c084fc 45%, #22d3ee);
  -webkit-background-clip: text; background-clip: text; color: transparent;
}
.glow { animation: pulse-glow 3.2s ease-in-out infinite; }
@keyframes pulse-glow {
  0%,100% { box-shadow: 0 0 28px -8px rgba(99,102,241,.75); }
  50%     { box-shadow: 0 0 58px -4px rgba(168,85,247,.9); }
}
.animate-fade-up { animation: fade-up .55s cubic-bezier(.2,.7,.3,1) both; }
@keyframes fade-up { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
.dot { width: 4px; height: 4px; border-radius: 99px; background: #334155; display: inline-block; }

/* ---- dark form controls (pierces into AppInput / AppSelect) ---- */
:deep(.input) {
  background: rgba(255,255,255,.045);
  border-color: rgba(255,255,255,.11);
  color: #e2e8f0;
}
:deep(.input::placeholder) { color: #5c6b85; }
:deep(.input:focus) {
  border-color: #818cf8;
  background: rgba(255,255,255,.07);
  box-shadow: 0 0 0 4px rgba(99,102,241,.18);
}
:deep(.label) { color: #93a4bd; }
:deep(select.input option) { background: #0b1120; color: #e2e8f0; }
:deep(.btn-primary) { box-shadow: 0 12px 34px -12px rgba(99,102,241,.95); }
:deep(.btn-secondary) { background: rgba(255,255,255,.05); border-color: rgba(255,255,255,.12); color: #cbd5e1; }
:deep(.btn-secondary:hover) { background: rgba(255,255,255,.09); }
</style>