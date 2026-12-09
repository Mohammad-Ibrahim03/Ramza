<?php

namespace App\Services;

use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ServiceCatalogue
{
    public function save(Request $request, ?Service $service = null): Service
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('services')->ignore($service?->id)],
            'category' => 'required|string|max:80',
            'min_price_cents' => 'required|integer|min:1|max:1000000',
            'concepts' => 'nullable|integer|min:0|max:100000',
            'revisions' => 'nullable|integer|min:0|max:100000',
            'deliverables' => 'nullable|integer|min:0|max:100000',
            'days' => 'nullable|integer|min:0|max:100000',
            'is_active' => 'nullable|boolean'
        ]);
        return DB::transaction(function () use ($request, $service, $data) {
            $model = $service?->exists ? Service::whereNull('deleted_at')->lockForUpdate()->findOrFail($service->id) : new Service;
            $model->fill([
                'name' => $data['name'],
                'category' => $data['category'],
                'min_price_cents' => $data['min_price_cents'],
                'pricing_rules' => array_intersect_key($data, array_flip(['concepts', 'revisions', 'deliverables', 'days'])),
                'is_active' => $request->boolean('is_active'),
            ]);
            if ($model->exists && $model->min_price_cents > $model->getOriginal('min_price_cents')) {
                DB::table('freelancer_services')->where('service_id', $model->id)->where('price_from_cents', '<', $model->min_price_cents)
                    ->update(['price_from_cents' => $model->min_price_cents]);
            }
            $model->save();
            app(MarketplaceEvents::class)->record($request->user()->id, 'service.saved', 'service', (string) $model->id, $data);
            return $model;
        });
    }

    public function hide(Service $service): void
    {
        abort_unless(Service::whereKey($service->id)->whereNull('deleted_at')->update(['is_active' => false, 'deleted_at' => now()]), 404);
    }
}
