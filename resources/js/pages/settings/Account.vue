<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import EmailChangeController from '@/actions/App/Http/Controllers/Settings/EmailChangeController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/account';
import { send } from '@/routes/verification';
import {
    AlertCircle,
    CheckCircle2,
    Clock3,
    Mail,
    MailCheck,
    MailWarning,
    RefreshCw,
    X,
} from 'lucide-vue-next';

type PendingEmailChange = {
    email: string | null;
    requestedAt: string | null;
    expiresAt: string | null;
};

type Props = {
    mustVerifyEmail: boolean;
    pendingEmailChange: PendingEmailChange;
    status?: string;
};

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'pages.account_settings.breadcrumb',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const emailDialogOpen = ref(false);

const pendingEmailChange = computed(() => props.pendingEmailChange);

const hasPendingEmailChange = computed(() =>
    Boolean(pendingEmailChange.value.email),
);

const statusMessageKey = computed(() => {
    if (!props.status?.startsWith('email-change-')) {
        return null;
    }

    return `pages.profile_settings.status.${props.status.replaceAll('-', '_')}`;
});

const isVerified = computed(() => Boolean(user.value.email_verified_at));

const formatDateTime = (value: string | null) =>
    value
        ? new Intl.DateTimeFormat(undefined, {
              dateStyle: 'medium',
              timeStyle: 'short',
          }).format(new Date(value))
        : '—';
</script>

<template>
    <Head :title="$t('pages.account_settings.meta_title')" />

    <h1 class="sr-only">{{ $t('pages.account_settings.meta_title') }}</h1>

    <div class="space-y-10">
        <Heading
            variant="small"
            :title="$t('pages.account_settings.heading_title')"
            :description="$t('pages.account_settings.heading_description')"
        />

        <section
            class="overflow-hidden rounded-2xl border border-border/70 bg-card shadow-sm"
        >
            <div
                class="flex flex-col gap-5 border-b border-border/70 bg-muted/20 p-6 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="flex gap-4">
                    <div
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                    >
                        <Mail class="size-5" />
                    </div>

                    <Heading
                        variant="small"
                        :title="$t('pages.profile_settings.email_title')"
                        :description="
                            $t('pages.profile_settings.email_description')
                        "
                    />
                </div>

                <Dialog v-model:open="emailDialogOpen">
                    <DialogTrigger as-child>
                        <Button type="button" variant="outline">
                            {{ $t('pages.profile_settings.change_email') }}
                        </Button>
                    </DialogTrigger>

                    <DialogContent class="sm:max-w-lg">
                        <DialogHeader>
                            <DialogTitle>
                                {{
                                    $t(
                                        'pages.profile_settings.email_change.dialog_title',
                                    )
                                }}
                            </DialogTitle>
                            <DialogDescription>
                                {{
                                    $t(
                                        'pages.profile_settings.email_change.dialog_description',
                                    )
                                }}
                            </DialogDescription>
                        </DialogHeader>

                        <Form
                            v-bind="EmailChangeController.store.form()"
                            reset-on-success
                            class="space-y-5"
                            v-slot="{ errors, processing, recentlySuccessful }"
                            @success="emailDialogOpen = false"
                        >
                            <div class="space-y-4">
                                <div class="grid gap-2">
                                    <Label for="new-email">
                                        {{
                                            $t(
                                                'pages.profile_settings.email_change.new_email',
                                            )
                                        }}
                                    </Label>
                                    <Input
                                        id="new-email"
                                        name="email"
                                        type="email"
                                        required
                                        autocomplete="email"
                                        :placeholder="
                                            $t('forms.email_placeholder')
                                        "
                                    />
                                    <InputError :message="errors.email" />
                                </div>

                                <div class="grid gap-2">
                                    <Label for="email-change-password">
                                        {{ $t('forms.current_password') }}
                                    </Label>
                                    <Input
                                        id="email-change-password"
                                        name="password"
                                        type="password"
                                        required
                                        autocomplete="current-password"
                                    />
                                    <InputError :message="errors.password" />
                                </div>
                            </div>

                            <div
                                class="rounded-lg border border-border/70 bg-muted/30 p-4 text-sm text-muted-foreground"
                            >
                                {{
                                    $t(
                                        'pages.profile_settings.email_change.dialog_description',
                                    )
                                }}
                            </div>

                            <DialogFooter
                                class="flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <span
                                    v-if="recentlySuccessful"
                                    class="text-sm text-muted-foreground"
                                >
                                    {{ $t('common.saved') }}
                                </span>

                                <div
                                    class="flex w-full flex-col-reverse gap-2 sm:w-auto sm:flex-row sm:justify-end"
                                >
                                    <Button
                                        type="button"
                                        variant="outline"
                                        :disabled="processing"
                                        @click="emailDialogOpen = false"
                                    >
                                        {{ $t('common.cancel') }}
                                    </Button>
                                    <Button
                                        type="submit"
                                        :disabled="processing"
                                    >
                                        {{
                                            $t(
                                                'pages.profile_settings.email_change.submit',
                                            )
                                        }}
                                    </Button>
                                </div>
                            </DialogFooter>
                        </Form>
                    </DialogContent>
                </Dialog>
            </div>

            <div class="space-y-6 p-6">
                <div
                    v-if="statusMessageKey"
                    class="flex gap-3 rounded-xl border border-border bg-muted/40 px-4 py-3 text-sm"
                >
                    <CheckCircle2 class="mt-0.5 size-4 shrink-0" />
                    <p>{{ $t(statusMessageKey) }}</p>
                </div>

                <div
                    class="grid gap-4 rounded-xl border border-border/70 bg-background p-4 sm:grid-cols-[1fr_auto] sm:items-center"
                >
                    <div class="flex gap-4">
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground"
                        >
                            <MailCheck v-if="isVerified" class="size-5" />
                            <MailWarning v-else class="size-5" />
                        </div>

                        <div class="min-w-0">
                            <p class="text-sm font-medium text-foreground">
                                {{
                                    $t(
                                        'pages.profile_settings.current_email',
                                    )
                                }}
                            </p>
                            <p
                                class="mt-1 break-all text-sm text-muted-foreground"
                            >
                                {{ user.email }}
                            </p>
                        </div>
                    </div>

                    <Badge
                        :variant="isVerified ? 'default' : 'secondary'"
                        class="w-fit"
                    >
                        {{
                            isVerified
                                ? $t('pages.profile_settings.verified')
                                : $t('pages.profile_settings.not_verified')
                        }}
                    </Badge>
                </div>

                <div
                    v-if="mustVerifyEmail && !isVerified"
                    class="rounded-xl border border-amber-500/20 bg-amber-500/10 p-4"
                >
                    <div class="flex gap-3">
                        <AlertCircle
                            class="mt-0.5 size-5 shrink-0 text-amber-600"
                        />

                        <div class="space-y-2 text-sm">
                            <p class="text-foreground">
                                {{ $t('pages.profile_settings.unverified') }}
                            </p>

                            <Link
                                :href="send()"
                                as="button"
                                class="font-medium text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                            >
                                {{
                                    $t(
                                        'pages.profile_settings.resend_verification',
                                    )
                                }}
                            </Link>

                            <p
                                v-if="status === 'verification-link-sent'"
                                class="font-medium text-green-600"
                            >
                                {{
                                    $t(
                                        'pages.profile_settings.verification_sent',
                                    )
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <div
                    v-if="hasPendingEmailChange"
                    class="rounded-xl border border-border/70 bg-muted/20 p-5"
                >
                    <div
                        class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div class="flex gap-3">
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-background text-muted-foreground"
                            >
                                <Clock3 class="size-5" />
                            </div>

                            <div>
                                <h3 class="text-sm font-semibold">
                                    {{
                                        $t(
                                            'pages.profile_settings.email_change.pending_title',
                                        )
                                    }}
                                </h3>
                                <p class="mt-1 text-sm text-muted-foreground">
                                    {{
                                        $t(
                                            'pages.profile_settings.email_change.dialog_description',
                                        )
                                    }}
                                </p>
                            </div>
                        </div>

                        <Badge variant="secondary" class="w-fit">
                            {{
                                $t(
                                    'pages.profile_settings.email_change.pending_title',
                                )
                            }}
                        </Badge>
                    </div>

                    <dl
                        class="mt-5 grid gap-3 text-sm sm:grid-cols-3"
                    >
                        <div
                            class="rounded-lg border border-border/70 bg-background p-3"
                        >
                            <dt class="text-muted-foreground">
                                {{
                                    $t(
                                        'pages.profile_settings.email_change.pending_email',
                                    )
                                }}
                            </dt>
                            <dd class="mt-1 break-all font-medium">
                                {{ pendingEmailChange.email }}
                            </dd>
                        </div>

                        <div
                            class="rounded-lg border border-border/70 bg-background p-3"
                        >
                            <dt class="text-muted-foreground">
                                {{
                                    $t(
                                        'pages.profile_settings.email_change.requested_at',
                                    )
                                }}
                            </dt>
                            <dd class="mt-1 font-medium">
                                {{
                                    formatDateTime(
                                        pendingEmailChange.requestedAt,
                                    )
                                }}
                            </dd>
                        </div>

                        <div
                            class="rounded-lg border border-border/70 bg-background p-3"
                        >
                            <dt class="text-muted-foreground">
                                {{
                                    $t(
                                        'pages.profile_settings.email_change.expires_at',
                                    )
                                }}
                            </dt>
                            <dd class="mt-1 font-medium">
                                {{
                                    formatDateTime(
                                        pendingEmailChange.expiresAt,
                                    )
                                }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-5 flex flex-col gap-2 sm:flex-row">
                        <Form
                            v-bind="EmailChangeController.resend.form()"
                            v-slot="{ processing }"
                        >
                            <Button
                                type="submit"
                                variant="outline"
                                :disabled="processing"
                                class="w-full sm:w-auto"
                            >
                                <RefreshCw class="size-4" />
                                {{
                                    $t(
                                        'pages.profile_settings.email_change.resend',
                                    )
                                }}
                            </Button>
                        </Form>

                        <Form
                            v-bind="EmailChangeController.destroy.form()"
                            v-slot="{ processing }"
                        >
                            <Button
                                type="submit"
                                variant="destructive"
                                :disabled="processing"
                                class="w-full sm:w-auto"
                            >
                                <X class="size-4" />
                                {{
                                    $t(
                                        'pages.profile_settings.email_change.cancel',
                                    )
                                }}
                            </Button>
                        </Form>
                    </div>
                </div>
            </div>
        </section>

        <DeleteUser />
    </div>
</template>