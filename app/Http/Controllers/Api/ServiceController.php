<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\ServiceCatalogue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceController extends Controller
{
    public function index()
    {
        return Service::whereNull('deleted_at')->orderBy('name')->paginate(15);
    }

    public function store(Request $request, ServiceCatalogue $catalogue)
    {
        return response()->json(['data' => $catalogue->save($request)], 201);
    }

    public function show(Service $service)
    {
        abort_if($service->deleted_at, 404);
        return ['data' => $service, 'freelancers' => DB::table('freelancer_services')
            ->join('users', 'users.id', '=', 'freelancer_services.freelancer_id')->where('service_id', $service->id)
            ->orderBy('users.full_name')->paginate(15, ['users.full_name', 'freelancer_services.price_from_cents'])];
    }

    public function update(Request $request, Service $service, ServiceCatalogue $catalogue)
    {
        return ['data' => $catalogue->save($request, $service)];
    }

    public function destroy(Request $request, Service $service, ServiceCatalogue $catalogue)
    {
        $request->validate(['confirmation' => 'accepted']);
        $catalogue->hide($service);
        return response()->noContent();
    }
}
