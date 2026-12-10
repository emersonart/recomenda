<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{
    collector: {
        id: number;
        name: string;
        question: string;
        color: string;
        token: string;
        organization_name: string;
    };
    attendants: Array<{
        id: number;
        name: string;
        code: string | null;
    }>;
}>();
</script>

<template>
    <Head :title="collector.organization_name" />
    <main class="flex min-h-screen items-center justify-center p-6">
        <p class="text-lg font-medium">{{ collector.question }}</p>
    </main>
</template>
