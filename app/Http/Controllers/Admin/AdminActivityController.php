<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\NormalizesSeoData;
use App\Http\Controllers\Concerns\ResolvesGoogleMaps;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\Request;

class AdminActivityController extends Controller
{
    use NormalizesSeoData;
    use ResolvesGoogleMaps;

    /**
     * Display a listing of activities.
     */
    public function index(Request $request)
    {
        $query = Activity::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $activities = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        return view('admin.activities.index', compact('activities'));
    }

    /**
     * Show the form for creating a new activity.
     */
    public function create(Request $request)
    {
        $initialTab = $request->query('tab', 'general');
        return view('admin.activities.create', compact('initialTab'));
    }

    /**
     * Store a newly created activity in storage.
     */
    public function store(Request $request)
    {
        $validated = $this->prepareActivityData($request);
        $activity = Activity::create($validated);

        if ($request->expectsJson()) {
            $activeTab = $request->input('active_tab', 'general');
            $isFinal = $activeTab === 'preview';

            return response()->json([
                'success' => true,
                'message' => $isFinal
                    ? 'Activity created successfully!'
                    : $this->stepSavedMessage($activeTab),
                'activity' => [
                    'id' => $activity->id,
                    'edit_url' => route('admin.activities.edit', $activity->id),
                    'update_url' => route('admin.activities.update', $activity->id),
                    'images' => $activity->images ?? [],
                    'primary_image' => $activity->primary_image,
                    'seo' => $activity->seo ?? [],
                ],
                'redirect_url' => $isFinal ? route('admin.activities.index') : null,
            ]);
        }

        return redirect()->route('admin.activities.index')->with('success', 'Activity created successfully!');
    }

    /**
     * Show the form for editing the specified activity.
     */
    public function edit(Request $request, $id)
    {
        $activity = Activity::findOrFail($id);
        $initialTab = $request->query('tab', 'general');
        return view('admin.activities.edit', compact('activity', 'initialTab'));
    }

    /**
     * Update the specified activity in storage.
     */
    public function update(Request $request, $id)
    {
        $activity = Activity::findOrFail($id);
        $validated = $this->prepareActivityData($request, $activity);
        $activity->update($validated);

        if ($request->expectsJson()) {
            $activeTab = $request->input('active_tab', 'general');
            $isFinal = $activeTab === 'preview';

            return response()->json([
                'success' => true,
                'message' => $isFinal
                    ? 'Activity updated successfully!'
                    : $this->stepSavedMessage($activeTab),
                'activity' => [
                    'id' => $activity->id,
                    'edit_url' => route('admin.activities.edit', $activity->id),
                    'update_url' => route('admin.activities.update', $activity->id),
                    'images' => $activity->images ?? [],
                    'primary_image' => $activity->primary_image,
                    'seo' => $activity->seo ?? [],
                ],
                'redirect_url' => $isFinal ? route('admin.activities.index') : null,
            ]);
        }

        return redirect()->route('admin.activities.index')->with('success', 'Activity updated successfully!');
    }

    /**
     * Validate and normalize activity data for both full and step-wise saves.
     */
    private function prepareActivityData(Request $request, ?Activity $existingActivity = null): array
    {
        $isStepSave = $request->boolean('step_save');
        $activeTab = $request->input('active_tab', 'preview');
        $isPartialStep = $isStepSave && $activeTab !== 'preview';

        $requireGeneral = !$isPartialStep || $activeTab === 'general';
        $requireLocation = !$isPartialStep || $activeTab === 'location';

        $validated = $request->validate(array_merge([
            'title' => ($requireGeneral ? 'required' : 'nullable') . '|string|max:255',
            'price' => ($requireGeneral ? 'required' : 'nullable') . '|numeric|min:0',
            'duration' => ($requireGeneral ? 'required' : 'nullable') . '|string|max:255',
            'location' => ($requireLocation ? 'required' : 'nullable') . '|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'country' => ($requireLocation ? 'required' : 'nullable') . '|string|max:255',
            'cancellation_policy' => 'nullable|string|max:255',
            'group_size' => 'nullable|integer|min:1',
            'languages' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'highlights' => 'nullable|array',
            'inclusions' => 'nullable|array',
            'exclusions' => 'nullable|array',
            'images' => 'nullable|array',
            'images.*' => 'nullable|string',
            'primary_image' => 'nullable|string',
            'map_url' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
        ], $this->seoValidationRules()));

        // Ensure non-null column defaults during partial step saves
        $validated['title'] = $validated['title'] ?? $existingActivity?->title ?? 'Untitled Activity';
        $validated['price'] = $validated['price'] ?? $existingActivity?->price ?? 0;
        $validated['duration'] = $validated['duration'] ?? $existingActivity?->duration ?? '1 Hour';
        $validated['location'] = $validated['location'] ?? $existingActivity?->location ?? '';
        $validated['country'] = $validated['country'] ?? $existingActivity?->country ?? 'India';

        if (!empty($validated['map_url'])) {
            $resolved = $this->convertGoogleMapsToEmbed($validated['map_url']);
            if (!empty($resolved['embed_url'])) {
                $validated['map_url'] = $resolved['embed_url'];
            }
        }

        $validated['is_active'] = $request->has('is_active');
        $validated['is_featured'] = $request->has('is_featured');

        $validated['highlights'] = array_values(array_filter($request->input('highlights', [])));
        $validated['inclusions'] = array_values(array_filter($request->input('inclusions', [])));
        $validated['exclusions'] = array_values(array_filter($request->input('exclusions', [])));
        $validated['images'] = array_values(array_filter($request->input('images', [])));
        $validated['seo'] = $this->extractNormalizedSeo($request, 'activities/seo');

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
                    $path = $file->store('activities', 'public');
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
            'location' => 'Location details saved successfully.',
            'features' => 'Highlights, inclusions & exclusions saved successfully.',
            'gallery' => 'Photo gallery saved successfully.',
            'seo' => 'SEO meta tags saved successfully.',
            default => 'Activity saved successfully.',
        };
    }

    /**
     * Remove the specified activity from storage.
     */
    public function destroy($id)
    {
        $activity = Activity::findOrFail($id);
        $activity->delete();

        return redirect()->route('admin.activities.index')->with('success', 'Activity deleted successfully!');
    }
}
