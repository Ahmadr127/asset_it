<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Location;
use App\Services\Integration\InventoryService;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __construct(protected InventoryService $inventory) {}

    public function sync()
    {
        $opts = $this->inventory->options();
        $locations = $opts['locations'] ?? collect();
        $count = 0;
        foreach ($locations as $loc) {
            $loc = (array) $loc;
            $name = $loc['name'] ?? $loc['label'] ?? null;
            if (! $name) continue;
            Location::updateOrCreate(
                ['name' => $name],
                [
                    'building' => $loc['building'] ?? null,
                    'floor' => $loc['floor'] ?? null,
                    'room' => $loc['room'] ?? null,
                    'is_active' => true,
                ]
            );
            $count++;
        }
        return redirect()->route('locations.index')->with('success', "Sinkron lokasi selesai ({$count} data).");
    }

    public function index(Request $request)
    {
        $search = $request->string('search')->toString();

        $locations = Location::query()
            ->when($search, fn ($q) => $q->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('building', 'like', "%{$search}%")
                    ->orWhere('room', 'like', "%{$search}%");
            }))
            ->orderBy('name')->orderBy('building')->orderBy('floor')
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString();

        return view('locations.index', compact('locations', 'search'));
    }

    public function create()
    {
        return view('locations.create');
    }

    public function store(Request $request)
    {
        Location::create($this->validated($request));

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function edit(Location $location)
    {
        return view('locations.edit', compact('location'));
    }

    public function update(Request $request, Location $location)
    {
        $location->update($this->validated($request));

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil diperbarui.');
    }

    public function destroy(Location $location)
    {
        if ($location->assets()->exists() || Asset::where('current_location_id', $location->id)->exists()) {
            return back()->with('error', 'Lokasi tidak dapat dihapus karena masih dipakai aset.');
        }

        $location->delete();

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'building' => ['nullable', 'string', 'max:120'],
            'floor' => ['nullable', 'string', 'max:30'],
            'room' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
