<?php

namespace App\Http\Controllers;

use App\Models\Route;
use App\Models\Stop;
use Illuminate\Http\Request;

class PidsController extends Controller
{
    public function index()
    {
        return view('pids.index');
    }

    public function getRoutes()
    {
        $routes = Route::with('stops')->get();
        $activeRoute = Route::with('stops')->where('is_active', true)->first();
        
        return response()->json([
            'routes' => $routes,
            'active_route' => $activeRoute
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'static_text' => 'required|string|max:50',
            'stops' => 'nullable|array',
            'stops.*' => 'required|string|max:255'
        ]);

        $route = Route::create([
            'title' => $validated['title'],
            'static_text' => $validated['static_text'],
            'is_active' => Route::count() === 0 ? true : false
        ]);

        if (!empty($validated['stops'])) {
            foreach ($validated['stops'] as $index => $stopName) {
                $route->stops()->create([
                    'name' => $stopName,
                    'order_num' => $index + 1
                ]);
            }
        }

        return response()->json(['message' => 'Rute berhasil ditambahkan']);
    }

    public function update(Request $request, Route $route)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'static_text' => 'required|string|max:50',
            'stops' => 'nullable|array',
            'stops.*' => 'required|string|max:255'
        ]);

        $route->update([
            'title' => $validated['title'],
            'static_text' => $validated['static_text']
        ]);

        // Rebuild stops
        $route->stops()->delete();
        if (!empty($validated['stops'])) {
            foreach ($validated['stops'] as $index => $stopName) {
                $route->stops()->create([
                    'name' => $stopName,
                    'order_num' => $index + 1
                ]);
            }
        }

        return response()->json(['message' => 'Rute berhasil diperbarui']);
    }

    public function destroy(Route $route)
    {
        $route->delete();
        return response()->json(['message' => 'Rute berhasil dihapus']);
    }

    public function setActive(Route $route)
    {
        Route::query()->update(['is_active' => false]);
        $route->update(['is_active' => true]);
        
        return response()->json(['message' => 'Rute aktif diperbarui']);
    }
}