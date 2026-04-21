<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ShieldCheck } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import TwoFactorSetupModal from '@/components/TwoFactorSetupModal.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { dashboard } from '@/routes';
import { enable } from '@/routes/two-factor';

type Props = {
    recentlyVerified: boolean;
    requiresConfirmation: boolean;
    twoFactorEnabled: boolean;
};

const props = defineProps<Props>();

defineOptions({
    layout: {
        title: 'pages.auth.two_factor_onboarding.layout_title',
        description: 'pages.auth.two_factor_onboarding.layout_description',
    },
});

const { hasSetupData, clearTwoFactorAuthData } = useTwoFactorAuth();
const showSetupModal = ref(false);
const showVerifiedModal = ref(false);

const shouldOpenVerifiedModal = computed(() => props.recentlyVerified);

onMounted(() => {
    showVerifiedModal.value = shouldOpenVerifiedModal.value;
});

onUnmounted(() => clearTwoFactorAuthData());
</script>

<template>
    <Head :title="$t('pages.auth.two_factor_onboarding.meta_title')" />

    <div class="mx-auto max-w-md">
        <div class="rounded-3xl border border-border/60 bg-card p-8 text-center shadow-sm space-y-6">

            <div class="flex justify-center">
                <div class="rounded-full bg-primary/10 p-4 text-primary">
                    <ShieldCheck class="size-6" />
                </div>
            </div>

            <div class="space-y-2">
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ $t('pages.auth.two_factor_onboarding.heading') }}
                </h1>

                <p class="text-sm text-muted-foreground">
                    {{ $t('pages.auth.two_factor_onboarding.description') }}
                </p>
            </div>

            <div class="space-y-3 pt-2">
                <Button
                    v-if="hasSetupData"
                    type="button"
                    class="w-full"
                    @click="showSetupModal = true"
                >
                    {{ $t('pages.auth.two_factor_onboarding.continue_setup') }}
                </Button>

                <Form
                    v-else
                    v-bind="enable.form()"
                    @success="showSetupModal = true"
                    #default="{ processing }"
                >
                    <Button
                        type="submit"
                        class="w-full"
                        :disabled="processing"
                    >
                        {{ $t('pages.auth.two_factor_onboarding.enable') }}
                    </Button>
                </Form>

                <Link
                    :href="dashboard()"
                    class="block text-sm text-muted-foreground hover:text-foreground"
                >
                    {{ $t('pages.auth.two_factor_onboarding.skip') }}
                </Link>
            </div>

        </div>
    </div>

    <Dialog :open="showVerifiedModal" @update:open="showVerifiedModal = $event">
        <DialogContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>
                    {{ $t('pages.auth.two_factor_onboarding.verified_modal_title') }}
                </DialogTitle>

                <DialogDescription>
                    {{ $t('pages.auth.two_factor_onboarding.verified_modal_description') }}
                </DialogDescription>
            </DialogHeader>

            <DialogFooter>
                <Button class="w-full" @click="showVerifiedModal = false">
                    {{ $t('pages.auth.two_factor_onboarding.verified_modal_action') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <TwoFactorSetupModal
        v-model:isOpen="showSetupModal"
        :requires-confirmation="requiresConfirmation"
        :two-factor-enabled="twoFactorEnabled"
        :redirect-url="dashboard.url()"
    />
</template>
