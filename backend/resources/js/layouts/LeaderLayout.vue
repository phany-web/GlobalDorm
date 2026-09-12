<template><SidebarLayout :menu="leaderMenu" role-key="role.leader" notifications-to="/leader/maintenance" /></template>

<script setup>
import SidebarLayout from '../components/common/SidebarLayout.vue';
import { leaderMenu } from '../utils/nav';
</script>