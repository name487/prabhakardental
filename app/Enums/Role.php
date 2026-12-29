<?php

namespace App\Enums;

enum Role: string
{
    case Receptionist = 'receptionist';
    case Doctor = 'doctor';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Receptionist => 'Receptionist',
            self::Doctor => 'Doctor',
            self::Admin => 'Administrator',
        };
    }

    /**
     * Abilities granted to each role. Users flagged `is_admin` additionally receive the Admin set.
     *
     * @return list<string>
     */
    public function abilities(): array
    {
        return match ($this) {
            self::Receptionist => [
                'patients.view', 'patients.manage', 'vitals.manage', 'appointments.manage', 'followups.manage',
                'billing.view', 'billing.manage', 'reception.dashboard',
            ],
            self::Doctor => [
                'patients.view', 'patients.manage', 'vitals.manage', 'appointments.manage', 'followups.manage',
                'billing.view', 'billing.manage', 'clinical.view', 'clinical.manage', 'libraries.clinical', 'treatments.add', 'doctor.dashboard',
            ],
            self::Admin => [
                'patients.view', 'patients.manage', 'patients.archive', 'patients.delete', 'billing.view', 'billing.void', 'libraries.clinical',
                'libraries.pricing', 'treatments.add', 'reports.view', 'users.manage', 'settings.manage', 'audit.view', 'backups.manage',
            ],
        };
    }
}
