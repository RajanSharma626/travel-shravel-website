<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\NormalizesSeoData;
use App\Http\Controllers\Concerns\ResolvesGoogleMaps;
use App\Http\Controllers\Controller;
use App\Models\Car;
use Illuminate\Http\Request;

class AdminCarController extends Controller
{
    use NormalizesSeoData;
    use ResolvesGoogleMaps;

    /**
     * Display a listing of cars.
     */
    public function index(Request $request)
    {
        $query = Car::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $cars = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        return view('admin.cars.index', compact('cars'));
    }

    /**
     * Show the form for creating a new car.
     */
    public function create(Request $request)
    {
        $initialTab = $request->query('tab', 'general');
        return view('admin.cars.create', compact('initialTab'));
    }

    /**
     * Store a newly created car in storage.
     */
    public function store(Request $request)
    {
        $validated = $this->prepareCarData($request);
        $car = Car::create($validated);

        if ($request->expectsJson()) {
            $activeTab = $request->input('active_tab', 'general');
            $isFinal = $activeTab === 'preview';

            return response()->json([
                'success' => true,
                'message' => $isFinal
                    ? 'Car created successfully!'
                    : $this->stepSavedMessage($activeTab),
                'car' => [
                    'id' => $car->id,
                    'slug' => $car->slug,
                    'edit_url' => route('admin.cars.edit', $car->id),
                    'update_url' => route('admin.cars.update', $car->id),
                    'images' => $car->images ?? [],
                    'primary_image' => $car->primary_image,
                    'seo' => $car->seo ?? [],
                ],
                'redirect_url' => $isFinal ? route('admin.cars.index') : null,
            ]);
        }

        return redirect()->route('admin.cars.index')->with('success', 'Car created successfully!');
    }

    /**
     * Show the form for editing the specified car.
     */
    public function edit(Request $request, $id)
    {
        $car = Car::findOrFail($id);
        $initialTab = $request->query('tab', 'general');
        return view('admin.cars.edit', compact('car', 'initialTab'));
    }

    /**
     * Update the specified car in storage.
     */
    public function update(Request $request, $id)
    {
        $car = Car::findOrFail($id);
        $validated = $this->prepareCarData($request, $car);
        $car->update($validated);

        if ($request->expectsJson()) {
            $activeTab = $request->input('active_tab', 'general');
            $isFinal = $activeTab === 'preview';

            return response()->json([
                'success' => true,
                'message' => $isFinal
                    ? 'Car updated successfully!'
                    : $this->stepSavedMessage($activeTab),
                'car' => [
                    'id' => $car->id,
                    'slug' => $car->slug,
                    'edit_url' => route('admin.cars.edit', $car->id),
                    'update_url' => route('admin.cars.update', $car->id),
                    'images' => $car->images ?? [],
                    'primary_image' => $car->primary_image,
                    'seo' => $car->seo ?? [],
                ],
                'redirect_url' => $isFinal ? route('admin.cars.index') : null,
            ]);
        }

        return redirect()->route('admin.cars.index')->with('success', 'Car updated successfully!');
    }

    /**
     * Validate and normalize car data for both full and step-wise saves.
     */
    private function prepareCarData(Request $request, ?Car $existingCar = null): array
    {
        $this->prepareNormalizedSlugInput($request);
        $isStepSave = $request->boolean('step_save');
        $activeTab = $request->input('active_tab', 'preview');
        $isPartialStep = $isStepSave && $activeTab !== 'preview';

        $requireGeneral = !$isPartialStep || $activeTab === 'general';
        $requireSpecs = !$isPartialStep || $activeTab === 'specs';

        $validated = $request->validate(array_merge([
            'name' => ($requireGeneral ? 'required' : 'nullable') . '|string|max:255',
            'category' => ($requireGeneral ? 'required' : 'nullable') . '|string|max:255',
            'price' => ($requireGeneral ? 'required' : 'nullable') . '|numeric|min:0',
            'agent_price' => 'nullable|numeric|min:0',
            'passengers' => ($requireSpecs ? 'required' : 'nullable') . '|integer|min:1',
            'transmission' => ($requireSpecs ? 'required' : 'nullable') . '|string|max:255',
            'bags' => ($requireSpecs ? 'required' : 'nullable') . '|integer|min:0',
            'doors' => ($requireSpecs ? 'required' : 'nullable') . '|integer|min:1',
            'description' => 'nullable|string',
            'features' => 'nullable|array',
            'images' => 'nullable|array',
            'images.*' => 'nullable|string',
            'primary_image' => 'nullable|string',
            'map_url' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
        ], $this->seoValidationRules('cars', $existingCar?->id)));

        // Ensure non-null column defaults during partial step saves
        $validated['name'] = $validated['name'] ?? $existingCar?->name ?? 'Untitled Vehicle';
        $this->finalizeNormalizedSlug($validated, $existingCar?->slug);
        $validated['category'] = $validated['category'] ?? $existingCar?->category ?? 'Sedan';
        $validated['price'] = $validated['price'] ?? $existingCar?->price ?? 0;
        $validated['agent_price'] = $request->exists('agent_price')
            ? ($validated['agent_price'] !== null && $validated['agent_price'] !== '' ? round((float) $validated['agent_price'], 2) : null)
            : $existingCar?->agent_price;
        $validated['passengers'] = $validated['passengers'] ?? $existingCar?->passengers ?? 4;
        $validated['transmission'] = $validated['transmission'] ?? $existingCar?->transmission ?? 'Manual';
        $validated['bags'] = $validated['bags'] ?? $existingCar?->bags ?? 2;
        $validated['doors'] = $validated['doors'] ?? $existingCar?->doors ?? 4;

        if (!empty($validated['map_url'])) {
            $resolved = $this->convertGoogleMapsToEmbed($validated['map_url']);
            if (!empty($resolved['embed_url'])) {
                $validated['map_url'] = $resolved['embed_url'];
            }
        }

        $validated['is_active'] = $request->has('is_active');
        $validated['is_featured'] = $request->has('is_featured');

        $validated['features'] = array_values(array_filter($request->input('features', [])));
        $validated['images'] = array_values(array_filter($request->input('images', [])));
        $validated['seo'] = $this->extractNormalizedSeo($request, 'cars/seo');

        $primaryInputValue = $request->input('primary_image');
        if (!empty($primaryInputValue) && in_array($primaryInputValue, $validated['images'], true)) {
            $validated['primary_image'] = $primaryInputValue;
        } else {
            $validated['primary_image'] = null;
        }

        if ($request->hasFile('image_files')) {
            $uploadedImages = [];
            foreach ($request->file('image_files') as $file) {
                if ($file->isValid()) {
                    $path = $file->store('cars', 'public');
                    $fullUrl = asset('storage/' . $path);
                    $uploadedImages[] = $fullUrl;

                    if ($primaryInputValue === $file->getClientOriginalName()) {
                        $validated['primary_image'] = $fullUrl;
                    }
                }
            }
            $validated['images'] = array_merge($validated['images'], $uploadedImages);
        }

        if (empty($validated['primary_image']) && !empty($validated['images'])) {
            $validated['primary_image'] = $validated['images'][0];
        }

        return $validated;
    }

    private function stepSavedMessage(string $tabKey): string
    {
        return match ($tabKey) {
            'general' => 'General information saved successfully.',
            'specs' => 'Specifications saved successfully.',
            'features' => 'Vehicle features saved successfully.',
            'gallery' => 'Photo gallery saved successfully.',
            'seo' => 'SEO meta tags saved successfully.',
            default => 'Car saved successfully.',
        };
    }

    /**
     * Remove the specified car from storage.
     */
    public function destroy($id)
    {
        $car = Car::findOrFail($id);
        $car->delete();

        return redirect()->route('admin.cars.index')->with('success', 'Car deleted successfully!');
    }
}
