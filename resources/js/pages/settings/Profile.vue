<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import SaveButton from '@/components/SaveButton.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useInitials } from '@/composables/useInitials';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

type Props = {
    mustVerifyEmail: boolean;
    status?: string;
};

defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.profile_settings.breadcrumb',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const { getInitials } = useInitials();
const displayName = computed(
    () => user.value.display_name || user.value.full_name || user.value.username || user.value.name,
);

const avatarPreview = ref<string | null>(null);

function onAvatarChange(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0];

    if (file) {
        avatarPreview.value = URL.createObjectURL(file);
    }
}
</script>

<template>
    <Head :title="$t('pages.profile_settings.meta_title')" />

    <h1 class="sr-only">{{ $t('pages.profile_settings.meta_title') }}</h1>

    <div class="rounded-xl border border-border/70 p-6 space-y-6">
        <Heading
            variant="small"
            :title="$t('pages.profile_settings.heading_title')"
            :description="$t('pages.profile_settings.heading_description')"
        />

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing, recentlySuccessful }"
        >
            <div class="flex items-center gap-5">
                <Avatar class="size-16">
                    <AvatarImage
                        :src="avatarPreview ?? (user.avatar as string) ?? ''"
                        :alt="displayName"
                    />
                    <AvatarFallback class="text-base">
                        {{ getInitials(displayName) }}
                    </AvatarFallback>
                </Avatar>

                <div class="space-y-1">
                    <Label
                        for="avatar"
                        class="inline-flex cursor-pointer items-center rounded-md border border-input bg-background px-3 py-1.5 text-sm font-medium shadow-xs transition-colors hover:bg-accent hover:text-accent-foreground"
                    >
                        {{ $t('pages.profile_settings.change_avatar') }}
                    </Label>
                    <input
                        id="avatar"
                        name="avatar"
                        type="file"
                        accept="image/jpeg,image/jpg,image/png,image/webp"
                        class="sr-only"
                        @change="onAvatarChange"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ $t('pages.profile_settings.avatar_hint') }}
                    </p>
                    <InputError :message="errors.avatar" />
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="first_name">{{ $t('forms.first_name') }}</Label>
                    <Input
                        id="first_name"
                        class="mt-1 block w-full"
                        name="first_name"
                        :default-value="user.first_name ?? ''"
                        required
                        autocomplete="given-name"
                        :placeholder="$t('forms.first_name')"
                    />
                    <InputError class="mt-2" :message="errors.first_name" />
                </div>

                <div class="grid gap-2">
                    <Label for="last_name">{{ $t('forms.last_name') }}</Label>
                    <Input
                        id="last_name"
                        class="mt-1 block w-full"
                        name="last_name"
                        :default-value="user.last_name ?? ''"
                        required
                        autocomplete="family-name"
                        :placeholder="$t('forms.last_name')"
                    />
                    <InputError class="mt-2" :message="errors.last_name" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="username">{{ $t('forms.username') }}</Label>
                <Input
                    id="username"
                    class="mt-1 block w-full"
                    name="username"
                    :default-value="user.username ?? ''"
                    required
                    autocomplete="username"
                    :placeholder="$t('forms.username_placeholder')"
                />
                <InputError class="mt-2" :message="errors.username" />
            </div>

            <div class="grid gap-2">
                <Label for="email">{{ $t('forms.email_address') }}</Label>
                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    :placeholder="$t('forms.email_address')"
                />
                <InputError class="mt-2" :message="errors.email" />
            </div>

            <div v-if="mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-muted-foreground">
                    {{ $t('pages.profile_settings.unverified') }}
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                    >
                        {{ $t('pages.profile_settings.resend_verification') }}
                    </Link>
                </p>

                <div
                    v-if="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    {{ $t('pages.profile_settings.verification_sent') }}
                </div>
            </div>

            <div class="flex items-center gap-4">
                <SaveButton :processing="processing" :recently-successful="recentlySuccessful" />
            </div>
        </Form>
    </div>
</template>
