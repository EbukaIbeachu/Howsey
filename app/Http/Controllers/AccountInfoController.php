<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Rent;
use App\Models\Tenant;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf as PdfFacade;
use Barryvdh\DomPDF\ServiceProvider;

class AccountInfoController extends Controller
{
    /**
     * Download a tenant's account ID and tenancy summary as a branded PDF.
     */
    public function forTenant(Tenant $tenant)
    {
        abort_unless(auth()->user()->hasPermission('tenants.view'), 403);

        $tenant->loadMissing(['company.settings', 'unit.building.company.settings', 'user', 'rents']);

        if (auth()->user()->isManager()) {
            $buildingManagerId = (int) optional(optional($tenant->unit)->building)->manager_id;
            abort_unless($buildingManagerId === (int) auth()->id(), 403, 'Unauthorized action.');
        }

        $company = $tenant->company ?? optional(optional($tenant->unit)->building)->company;
        $accountUser = $tenant->user ?: User::where('email', $tenant->email)->first();

        $data = [
            'variant' => 'tenant',
            'accountUser' => $accountUser,
            'tenant' => $tenant,
            'company' => $company,
            'accountId' => (string) ($tenant->email ?: optional($accountUser)->email ?: ''),
            'displayName' => $tenant->full_name ?: (optional($accountUser)->name ?: 'Tenant'),
            'accountStatus' => $tenant->active ? 'Active' : 'Inactive',
            'phone' => $tenant->phone ?: optional($accountUser)->phone,
            'roleLabel' => 'Tenant',
            'building' => optional($tenant->unit)->building,
            'unit' => $tenant->unit,
            'rent' => $this->activeRent($tenant),
            'nextDueDate' => $this->cappedNextDueDate($this->activeRent($tenant)),
        ];

        return $this->renderPdf($data, 'Account_Info_'.$this->safeName($data['displayName']));
    }

    /**
     * Download any user's account details as a branded PDF. Tenant-role users
     * get the tenancy summary; staff users get a plain account sheet.
     */
    public function forUser(User $user)
    {
        abort_unless(auth()->user()->hasPermission('users.view'), 403);
        $this->abortIfOutsideCompany($user);

        $user->loadMissing(['role', 'company.settings', 'tenant.unit.building.company.settings', 'tenant.rents']);

        if (auth()->user()->isManager()) {
            if (! $user->isTenant()) {
                abort(403, 'Unauthorized action.');
            }
            $managerId = optional(optional(optional($user->tenant)->unit)->building)->manager_id;
            abort_unless($managerId === (int) auth()->id(), 403, 'Unauthorized action.');
        }

        $tenant = $user->tenant;
        $company = $user->company ?? optional(optional($tenant?->unit)->building)->company;

        if ($tenant) {
            $data = [
                'variant' => 'tenant',
                'accountUser' => $user,
                'tenant' => $tenant,
                'company' => $company,
                'accountId' => (string) ($tenant->email ?: $user->email),
                'displayName' => $tenant->full_name ?: $user->name,
                'accountStatus' => $user->is_active ? 'Active' : 'Inactive',
                'phone' => $tenant->phone ?: $user->phone,
                'roleLabel' => 'Tenant',
                'building' => optional($tenant->unit)->building,
                'unit' => $tenant->unit,
                'rent' => $this->activeRent($tenant),
                'nextDueDate' => $this->cappedNextDueDate($this->activeRent($tenant)),
            ];

            return $this->renderPdf($data, 'Account_Info_'.$this->safeName($data['displayName']));
        }

        $data = [
            'variant' => 'staff',
            'accountUser' => $user,
            'tenant' => null,
            'company' => $company,
            'accountId' => (string) $user->email,
            'displayName' => $user->name,
            'accountStatus' => $user->is_active ? 'Active' : 'Inactive',
            'phone' => $user->phone,
            'roleLabel' => ucfirst(str_replace('_', ' ', (string) optional($user->role)->name ?: 'Staff')),
            'building' => null,
            'unit' => null,
            'rent' => null,
        ];

        return $this->renderPdf($data, 'Account_Info_'.$this->safeName($user->name));
    }

    private function activeRent(Tenant $tenant)
    {
        return $tenant->rents->firstWhere('status', 'ACTIVE')
            ?? $tenant->rents->sortByDesc('start_date')->first();
    }

    /**
     * The next due date based on the rent's interval, but never past the
     * tenancy end. A fully-paid fixed-term tenancy therefore shows its end
     * date instead of a date beyond the lease.
     */
    private function cappedNextDueDate(?Rent $rent)
    {
        $next = optional($rent)->next_due_date;

        if (! $next) {
            return null;
        }

        $tenancyEnd = optional($rent)->end_date;

        return ($tenancyEnd && $next->gt($tenancyEnd)) ? $tenancyEnd->copy() : $next;
    }

    private function renderPdf(array $data, string $filename)
    {
        if (! app()->bound('dompdf.wrapper')) {
            app()->register(ServiceProvider::class);
        }

        $data['generatedBy'] = optional(auth()->user())->name ?? 'HOWSEY';
        $data['generatedAt'] = now()->format('F d, Y H:i');
        $data['logoPath'] = $this->resolveLogoPath($data['company']);

        return PdfFacade::loadView('accounts.account-info-pdf', $data)
            ->setPaper('a4')
            ->download($filename.'.pdf');
    }

    private function resolveLogoPath(?Company $company): ?string
    {
        $logoPath = optional(optional($company)->settings)->logo_path;

        if (! $logoPath) {
            return null;
        }

        $candidate = storage_path('app/public/'.$logoPath);

        return file_exists($candidate) ? $candidate : null;
    }

    private function abortIfOutsideCompany(User $user): void
    {
        if (! auth()->user()->isSuperAdmin() && $user->isSuperAdmin()) {
            abort(403, 'Unauthorized action.');
        }

        if (! auth()->user()->isSuperAdmin() && (int) $user->company_id !== (int) auth()->user()->company_id) {
            abort(403, 'Unauthorized action.');
        }
    }

    private function safeName(?string $name): string
    {
        $clean = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) $name), '_');

        return $clean !== '' ? $clean : 'Account';
    }
}
