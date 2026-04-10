<script setup lang="ts">
import AuthLayout from '@/layouts/auth/AuthSimpleLayout.vue';
import CookieConsentOverlay from '@/components/CookieConsentOverlay.vue';
import LanguagePickerModal from '@/components/LanguagePickerModal.vue';

const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <AuthLayout :title="title" :description="description">
        <slot />
    </AuthLayout>
    <LanguagePickerModal />
    <CookieConsentOverlay />
</template>
