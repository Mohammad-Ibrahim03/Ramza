<?php

namespace App\Services;

use App\Models\{Deliverable, FreelancerProfile, Invoice, Payment, Project, Service, User};

class AdminMarketplaceSummary
{
    public function totals(): array
    {
        return [
            'counts' => [
                'users' => User::count(), 'freelancers' => FreelancerProfile::count(),
                'services' => Service::whereNull('deleted_at')->count(), 'projects' => Project::count(),
                'invoices' => Invoice::count(), 'deliverables' => Deliverable::count(),
            ],
            'settled_commission_cents_by_currency' => Payment::where('kind', 'commission')->where('status', 'settled')
                ->groupBy('currency')->selectRaw('currency, SUM(amount_cents) AS total')->pluck('total', 'currency')
                ->map(fn ($total) => (int) $total),
        ];
    }
}
