<template>
  <div class="h-64"><Doughnut :data="data" :options="opts" /></div>
</template>

<script setup>
import { computed } from 'vue';
import { Doughnut } from 'vue-chartjs';
import { Chart as ChartJS, Title, Tooltip, Legend, ArcElement } from 'chart.js';
ChartJS.register(Title, Tooltip, Legend, ArcElement);

const props = defineProps({ data: { type: Object, required: true }, options: { type: Object, default: () => ({}) } });
const opts = computed(() => ({ responsive: true, maintainAspectRatio: false, cutout: '65%', plugins: { legend: { position: 'bottom' } }, ...props.options }));
</script>