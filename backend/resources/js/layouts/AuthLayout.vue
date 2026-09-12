<template>
  <div class="min-h-screen bg-slate-950 flex items-center justify-center p-4 relative overflow-hidden">
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-indigo-600/25 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-32 -right-24 w-96 h-96 bg-violet-600/20 rounded-full blur-3xl"></div>
    <div class="relative z-10 w-full max-w-md">
      <div class="text-center mb-7">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 shadow-xl shadow-indigo-500/30 mb-3">
          <FontAwesomeIcon :icon="logoIcon" class="text-white" />
        </div>
        <h1 class="text-3xl font-bold text-white tracking-tight">DormPay</h1>
        <p class="text-indigo-300/80 text-sm mt-1">Student Housing &amp; Payment Management</p>
      </div>
      <div class="bg-white rounded-3xl shadow-2xl p-7"><router-view /></div>
      <p class="text-center text-[11px] text-slate-500 mt-5">Phnom Penh, Cambodia - USD / KHR - Asia/Phnom_Penh</p>
    </div>
  </div>
</template>

<script setup>
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { logoIcon } from '../utils/icons';
</script>