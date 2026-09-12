<template><SidebarLayout :menu="leaderMenu" role-label="Floor Leader" notifications-to="/leader/maintenance" /></template>

<script setup>
import SidebarLayout from '../components/common/SidebarLayout.vue';
import { leaderMenu } from '../utils/nav';
</script>