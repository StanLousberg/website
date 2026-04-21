<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login, privacyPolicy, termsOfService } from '@/routes';
import { store } from '@/routes/register';

defineOptions({
    layout: {
        title: 'pages.auth.register.layout_title',
        description: 'pages.auth.register.layout_description',
    },
});
</script>

<template>
    <Head :title="$t('pages.auth.register.meta_title')" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <input type="hidden" name="locale" :value="$page.props.locale.current" />
        <div class="grid gap-6">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="first_name">{{ $t('forms.first_name') }}</Label>
                    <Input
                        id="first_name"
                        type="text"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="given-name"
                        name="first_name"
                        :placeholder="$t('forms.first_name')"
                    />
                    <InputError :message="errors.first_name" />
                </div>

                <div class="grid gap-2">
                    <Label for="last_name">{{ $t('forms.last_name') }}</Label>
                    <Input
                        id="last_name"
                        type="text"
                        required
                        :tabindex="2"
                        autocomplete="family-name"
                        name="last_name"
                        :placeholder="$t('forms.last_name')"
                    />
                    <InputError :message="errors.last_name" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="username">{{ $t('forms.username') }}</Label>
                <Input
                    id="username"
                    type="text"
                    required
                    :tabindex="3"
                    autocomplete="username"
                    name="username"
                    :placeholder="$t('forms.username_placeholder')"
                />
                <InputError :message="errors.username" />
            </div>

            <div class="grid gap-2">
                <Label for="email">{{ $t('forms.email_address') }}</Label>
                <Input
                    id="email"
                    type="email"
                    required
                    :tabindex="4"
                    autocomplete="email"
                    name="email"
                    :placeholder="$t('forms.email_placeholder')"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">{{ $t('forms.password') }}</Label>
                <PasswordInput
                    id="password"
                    required
                    :tabindex="5"
                    autocomplete="new-password"
                    name="password"
                    :placeholder="$t('forms.password')"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">{{ $t('forms.confirm_password') }}</Label>
                <PasswordInput
                    id="password_confirmation"
                    required
                    :tabindex="6"
                    autocomplete="new-password"
                    name="password_confirmation"
                    :placeholder="$t('forms.confirm_password')"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <div class="space-y-2">
                <Label for="legal_acceptance" class="flex items-start gap-3 leading-6">
                    <Checkbox
                        id="legal_acceptance"
                        name="legal_acceptance"
                        value="1"
                        :tabindex="7"
                        class="mt-1"
                    />

                    <div class="space-y-1">
                        <p class="text-sm text-muted-foreground">
                            {{ $t('pages.auth.register.legal_acceptance_help_prefix') }}
                            <TextLink :href="termsOfService()" class="underline underline-offset-4">
                                {{ $t('navigation.terms_of_service') }}
                            </TextLink>
                            {{ $t('pages.auth.register.legal_acceptance_help_connector') }}
                            <TextLink :href="privacyPolicy()" class="underline underline-offset-4">
                                {{ $t('navigation.privacy_policy') }}
                            </TextLink>.
                        </p>
                    </div>
                </Label>

                <InputError :message="errors.legal_acceptance" />
            </div>

            <Button
                type="submit"
                class="mt-2 w-full"
                tabindex="8"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                {{ $t('pages.auth.register.create_account') }}
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            {{ $t('pages.auth.register.have_account') }}
            <TextLink
                :href="login()"
                class="underline underline-offset-4"
                :tabindex="9"
                >{{ $t('auth.login') }}</TextLink
            >
        </div>
    </Form>
</template>
