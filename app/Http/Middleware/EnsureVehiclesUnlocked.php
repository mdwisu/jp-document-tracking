<?php

namespace App\Http\Middleware;

use App\Models\VehicleSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVehiclesUnlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! VehicleSetting::current()->hasPassword()) {
            return $next($request);
        }

        if (! $request->session()->get('vehicles_unlocked')) {
            return redirect()->route('vehicles.unlockForm');
        }

        return $next($request);
    }
}
