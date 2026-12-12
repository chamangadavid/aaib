<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Models\HeroSection;
use Inertia\Inertia;

class HeroSectionController extends Controller
{
    
    // public function index()
    // {
    //     return Inertia::render('MyAAIB/HeroSection/Index');
    // }

     /**
     * Display all hero images.
     */
    // public function index()
    // {
    //    $heroSections = HeroSection::orderBy('sort_order')
    //         ->orderByDesc('created_at')
    //         ->paginate(10)
    //         ->withQueryString();

    //     return Inertia::render('MyAAIB/HeroSection/Index', [
    //         'heroSections' => $heroSections,
    //     ]);
    // }


public function index(Request $request)
{
    $query = HeroSection::query();

    if ($request->filled('search')) {
        $search = $request->search;

        $query->where(function ($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
                ->orWhere('alt_text', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        });
    }

    if ($request->status === 'published') {
        $query->where('is_active', true);
    } elseif ($request->status === 'unpublished') {
        $query->where('is_active', false);
    }

    $heroSections = $query
        ->orderBy('sort_order')
        ->orderByDesc('created_at')
        ->paginate(10)
        ->withQueryString();

    return Inertia::render('MyAAIB/HeroSection/Index', [
        'heroSections' => $heroSections,

        'stats' => [
            'total' => HeroSection::count(),
            'published' => HeroSection::where('is_active', true)->count(),
            'unpublished' => HeroSection::where('is_active', false)->count(),
        ],
    ]);
}



// public function index()
// {
//     $heroSections = HeroSection::orderBy('sort_order')
//         ->orderByDesc('created_at')
//         ->paginate(10)
//         ->withQueryString();

//     return Inertia::render('MyAAIB/HeroSection/Index', [
//         'heroSections' => $heroSections,

//         'stats' => [
//             'total' => HeroSection::count(),
//             'published' => HeroSection::where('is_active', true)->count(),
//             'unpublished' => HeroSection::where('is_active', false)->count(),
//         ],
//     ]);
// }

    /**
     * Store a new hero image.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        $imagePath = $request->file('image')
            ->store('hero-sections', 'public');

        HeroSection::create([
            'title' => $validated['title'] ?? null,
            'alt_text' => $validated['alt_text'] ?? null,
            'description' => $validated['description'] ?? null,
            'image_path' => $imagePath,
            'sort_order' => $validated['sort_order'],
            'is_active' => $validated['is_active'],
        ]);

        return redirect()
            ->route('hero-section.index')
            ->with('success', 'Hero image uploaded successfully.');
    }

    /**
     * Update an existing hero image.
     */
    public function update(Request $request, HeroSection $heroSection)
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')
                ->store('hero-sections', 'public');

            // Delete old image after successful upload.
            Storage::disk('public')->delete($heroSection->image_path);

            $heroSection->image_path = $newImagePath;
        }

        $heroSection->update([
            'title' => $validated['title'] ?? null,
            'alt_text' => $validated['alt_text'] ?? null,
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'],
            'is_active' => $validated['is_active'],
            'image_path' => $heroSection->image_path,
        ]);

        return redirect()
            ->route('hero-section.index')
            ->with('success', 'Hero image updated successfully.');
    }

    /**
     * Delete a hero image.
     */
    public function destroy(HeroSection $heroSection)
    {
        Storage::disk('public')->delete($heroSection->image_path);

        $heroSection->delete();

        return redirect()
            ->route('hero-section.index')
            ->with('success', 'Hero image deleted successfully.');
    }

}
