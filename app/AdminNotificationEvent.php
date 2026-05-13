<?php

namespace App;

enum AdminNotificationEvent
{
    case UserRegistered;
    case UserSuspended;
    case UserUnsuspended;
    case UserPasswordChanged;
    case UserTwoFactorReset;
    case UserDeleted;
    case AdminRoleAssigned;
    case AdminRoleRemoved;
    case UserEmailChanged;

    public function value(): string
    {
        return match ($this) {
            self::UserRegistered => 'admin.user_registered',
            self::UserSuspended => 'admin.user_suspended',
            self::UserUnsuspended => 'admin.user_unsuspended',
            self::UserPasswordChanged => 'admin.user_password_changed',
            self::UserTwoFactorReset => 'admin.user_2fa_reset',
            self::UserDeleted => 'admin.user_deleted',
            self::AdminRoleAssigned => 'admin.admin_role_assigned',
            self::AdminRoleRemoved => 'admin.admin_role_removed',
            self::UserEmailChanged => 'admin.user_email_changed',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::UserRegistered => 'Nieuwe gebruiker',
            self::UserSuspended => 'Gebruiker geblokkeerd',
            self::UserUnsuspended => 'Blokkade opgeheven',
            self::UserPasswordChanged => 'Wachtwoord gewijzigd',
            self::UserTwoFactorReset => '2FA gereset',
            self::UserDeleted => 'Gebruiker verwijderd',
            self::AdminRoleAssigned => 'Adminrol toegekend',
            self::AdminRoleRemoved => 'Adminrol verwijderd',
            self::UserEmailChanged => 'E-mailadres gewijzigd',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::UserRegistered => 'Wanneer een nieuwe gebruiker zich registreert.',
            self::UserSuspended => 'Wanneer een account door een admin wordt geblokkeerd.',
            self::UserUnsuspended => 'Wanneer de blokkade van een account wordt opgeheven.',
            self::UserPasswordChanged => 'Wanneer een admin het wachtwoord van een gebruiker wijzigt.',
            self::UserTwoFactorReset => 'Wanneer een admin 2FA voor een gebruiker uitschakelt.',
            self::UserDeleted => 'Wanneer een gebruikersaccount wordt verwijderd.',
            self::AdminRoleAssigned => 'Wanneer een gebruiker adminrechten krijgt.',
            self::AdminRoleRemoved => 'Wanneer adminrechten worden verwijderd.',
            self::UserEmailChanged => 'Wanneer een admin het e-mailadres van een gebruiker wijzigt.',
        };
    }

    public function category(): string
    {
        return match ($this) {
            self::UserRegistered => 'Nieuwe gebruikers',
            self::UserSuspended, self::UserUnsuspended, self::UserDeleted => 'Accountstatus',
            self::UserPasswordChanged, self::UserTwoFactorReset, self::UserEmailChanged => 'Beveiliging',
            self::AdminRoleAssigned, self::AdminRoleRemoved => 'Rollen/rechten',
        };
    }

    public static function fromValue(string $value): ?self
    {
        foreach (self::cases() as $event) {
            if ($event->value() === $value) {
                return $event;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $event): string => $event->value(), self::cases());
    }
}
