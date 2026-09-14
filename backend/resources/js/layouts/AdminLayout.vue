<template><SidebarLayout :menu="adminMenu" role-key="role.admin" notifications-to="/admin/notifications" /></template>

<script setup>
import SidebarLayout from '../components/common/SidebarLayout.vue';
import { adminMenu } from '../utils/nav';
</script>