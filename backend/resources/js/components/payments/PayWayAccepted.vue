<template>
  <div class="rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2.5 dark:border-slate-700 dark:bg-slate-900/30">
    <p class="text-[11px] font-semibold text-[#697386] dark:text-slate-400">{{ $t('pay.weAccept') }}</p>

    <!-- PayWay guidelines: 10px clear space around a logo, 4px between them,
         every logo at least 20px high, labels in #697386. -->
    <div class="mt-2 flex flex-wrap items-center gap-1">
      <template v-for="brand in brands" :key="brand.label">
        <span v-if="brand.logo" class="p-2.5">
          <img :src="brand.logo" :alt="brand.label" class="h-5 w-auto" />
        </span>
        <span
          v-else
          class="flex h-5 items-center rounded-md px-2 text-[10px] font-bold tracking-wide"
          :class="brand.colour ? 'text-white' : 'bg-slate-200 text-[#697386] dark:bg-slate-700 dark:text-slate-200'"
          :style="brand.colour ? { backgroundColor: colourOf(brand) } : {}"
        >{{ brand.label }}</span>
      </template>
    </div>
  </div>
</template>

<script setup>
import { PAYWAY_ACCEPTED, PAYWAY_COLOURS } from '../../utils/constants';

const brands = PAYWAY_ACCEPTED;
const colourOf = (brand) => PAYWAY_COLOURS[brand.colour] || PAYWAY_COLOURS.blue;
</script>
