<template>
  <div class="min-h-screen lg:grid lg:grid-cols-5 bg-slate-50">
    <!-- Brand panel -->
    <div class="relative hidden lg:flex lg:col-span-2 flex-col justify-between overflow-hidden bg-slate-950 p-10 xl:p-14">
      <div class="absolute -top-24 -left-24 w-96 h-96 bg-indigo-600/30 rounded-full blur-3xl"></div>
      <div class="absolute bottom-0 -right-20 w-96 h-96 bg-violet-600/25 rounded-full blur-3xl"></div>
      <div class="absolute top-1/3 left-1/4 w-64 h-64 bg-fuchsia-500/15 rounded-full blur-3xl"></div>

      <div class="relative flex items-center gap-3">
        <AppLogo size="md" />
        <div>
          <div class="text-white font-bold text-lg leading-tight tracking-tight">DormPay</div>
          <div class="text-[11px] text-indigo-300/70 uppercase tracking-[0.18em]">Student Housing</div>
        </div>
      </div>

      <div class="relative">
        <h1 class="text-3xl xl:text-4xl font-bold text-white leading-tight tracking-tight">
          Manage your dorm,<br />effortlessly.
        </h1>
        <p class="mt-4 text-slate-400 text-sm leading-relaxed max-w-sm">
          Beds, billing, payments and maintenance — one modern platform built for Cambodian student housing.
        </p>

        <ul class="mt-9 space-y-4">
          <li v-for="f in features" :key="f.text" class="flex items-center gap-3.5">
            <span class="w-9 h-9 rounded-xl bg-white/10 ring-1 ring-white/10 flex items-center justify-center text-indigo-300 flex-shrink-0">
              <AppIcon :name="f.icon" :size="15" />
            </span>
            <span class="text-sm text-slate-300">{{ f.text }}</span>
          </li>
        </ul>
      </div>

      <div class="relative flex items-center gap-4 text-[11px] text-slate-500">
        <span class="flex items-center gap-1.5"><AppIcon name="MapPin" :size="11" /> Phnom Penh, Cambodia</span>
        <span class="w-1 h-1 rounded-full bg-slate-700"></span>
        <span>USD / KHR</span>
        <span class="w-1 h-1 rounded-full bg-slate-700"></span>
        <span>Asia/Phnom_Penh</span>
      </div>
    </div>

    <!-- Form panel -->
    <div class="lg:col-span-3 flex flex-col justify-center px-5 py-10 sm:px-10 lg:px-16">
      <div class="w-full max-w-md mx-auto">
        <div class="lg:hidden text-center mb-8">
          <AppLogo size="lg" class="mx-auto mb-3" />
          <h1 class="text-2xl font-bold text-slate-800 tracking-tight">DormPay</h1>
          <p class="text-sm text-slate-400 mt-0.5">Student Housing &amp; Payment Management</p>
        </div>

        <div class="bg-white rounded-3xl shadow-xl shadow-slate-900/5 ring-1 ring-slate-200/70 p-6 sm:p-8">
          <router-view />
        </div>

        <p class="text-center text-[11px] text-slate-400 mt-6">
          &copy; {{ year }} DormPay &middot; All rights reserved
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import AppLogo from '../components/common/AppLogo.vue';
import AppIcon from '../components/common/AppIcon.vue';

const year = new Date().getFullYear();

const features = [
  { icon: 'BedDouble', text: 'Dorm, floor, room and bed-level assignment' },
  { icon: 'Receipt', text: 'Automated billing with USD & KHR support' },
  { icon: 'CreditCard', text: 'Online payments, confirmations and receipts' },
  { icon: 'Wrench', text: 'Maintenance requests with photos and status' },
  { icon: 'Bell', text: 'Instant notifications and announcements' },
];
</script>