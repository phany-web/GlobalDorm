<template><SidebarLayout :menu="adminMenu" role-label="Administrator" /></template>

<script setup>
import SidebarLayout from '../components/common/SidebarLayout.vue';
import { adminMenu } from '../utils/nav';
</script>