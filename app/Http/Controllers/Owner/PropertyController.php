<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePropertyRequest;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    public function edit(): Response
    {
        $property = auth()->user()->properties()->firstOrFail();
        Gate::authorize('view', $property);

        return Inertia::render('Owner/Property/Edit', ['property' => $property]);
    }

    public function update(UpdatePropertyRequest $request, Property $property): RedirectResponse
    {
        $property->update($request->validated());

        return back()->with('success', 'Data kost berhasil diperbarui.');
    }
}
