<?php

namespace App\Http\Controllers\Media;

use App\Http\Controllers\Controller;
use App\Models\Media\News;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class NewsController extends Controller
{

    public function GetNews()
    {
        return Inertia::render('MyAAIB/News/Index');
    }

     // GET all
    public function index(Request $request)
    {
        $search = $request->search;

        $news = News::when($search, function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%");
            })
            ->orderBy('id', 'desc')
            ->get();

        return response()->json(['news' => $news]);
    }
    

public function store(Request $request)
{
    $validated = $request->validate([
        'title' => ['required', 'string', 'max:255'],
        'date' => ['required', 'date'],
        'category' => ['required', 'string', 'max:255'],
        'summary' => ['required', 'string'],
        'author' => ['required', 'string', 'max:255'],
        'image' => [
            'nullable',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:5120',
        ],
        'featured' => ['nullable', 'boolean'],
        'read_time' => ['nullable', 'string', 'max:100'],
    ]);

    // Store uploaded news image
    $imagePath = null;

    if ($request->hasFile('image')) {
        $imagePath = $request->file('image')
            ->store('news', 'public');
    }

    $news = News::create([
        'title' => $validated['title'],
        'date' => $validated['date'],
        'category' => $validated['category'],
        'summary' => $validated['summary'],
        'author' => $validated['author'],
        'image' => $imagePath,
        'featured' => $validated['featured'] ?? false,
        'read_time' => $validated['read_time'] ?? null,
    ]);

    return response()->json([
        'message' => 'News created successfully',
        'news' => $news,
    ], 201);
}

    // public function store(Request $request)
    // {
    //     $request->validate([
    //         'title' => 'required',
    //         'date' => 'required|date',
    //         'category' => 'required',
    //         'summary' => 'required',
    //         'author' => 'required',
    //         'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'
    //     ]);

    //     $data = $request->except('image');

    //     // HANDLE IMAGE PROPERLY
    //     if ($request->hasFile('image')) {

    //         $file = $request->file('image');

    //         // optional: unique name
    //         $filename = time().'_'.$file->getClientOriginalName();

    //         // store in public disk
    //         $path = $file->storeAs('news', $filename, 'public');

    //         $data['image'] = $path;
    //     }

    //     $news = News::create($data);

    //     return response()->json([
    //         'message' => 'News created successfully',
    //         'news' => $news
    //     ]);
    // }

    // public function update(Request $request, $id)
    // {
    //     $news = News::findOrFail($id);

    //     $request->validate([
    //         'title' => 'required',
    //         'date' => 'required|date',
    //         'category' => 'required',
    //         'summary' => 'required',
    //         'author' => 'required',
    //         'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'
    //     ]);

    //     $data = $request->except('image');

    //     // replace image if new uploaded
    //     if ($request->hasFile('image')) {

    //         // delete old image safely
    //         if ($news->image && Storage::disk('public')->exists($news->image)) {
    //             Storage::disk('public')->delete($news->image);
    //         }

    //         $path = $request->file('image')->store('news', 'public');
    //         $data['image'] = $path;
    //     }

    //     $news->update($data);

    //     return response()->json([
    //         'message' => 'Updated successfully',
    //         'news' => $news
    //     ]);
    // }

    /**
 * Update an existing news article.
 */
public function update(Request $request, $id)
{
    //dd($request->all());
    $news = News::findOrFail($id);

    $validated = $request->validate([
        'title' => ['required', 'string', 'max:255'],
        'date' => ['required', 'date'],
        'category' => ['required', 'string', 'max:255'],
        'summary' => ['required', 'string'],
        'author' => ['required', 'string', 'max:255'],
        'image' => [
            'nullable',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:5120',
        ],
        'featured' => ['nullable', 'boolean'],
        'read_time' => ['nullable', 'string', 'max:100'],
    ]);

    // Replace image if a new one was uploaded
    if ($request->hasFile('image')) {

        // Upload the new image
        $newImagePath = $request->file('image')
            ->store('news', 'public');

        // Delete the old image after successful upload
        if ($news->image && Storage::disk('public')->exists($news->image)) {
            Storage::disk('public')->delete($news->image);
        }

        $news->image = $newImagePath;
    }

    $news->update([
        'title' => $validated['title'],
        'date' => $validated['date'],
        'category' => $validated['category'],
        'summary' => $validated['summary'],
        'author' => $validated['author'],
        'featured' => $validated['featured'] ?? false,
        'read_time' => $validated['read_time'] ?? null,
        'image' => $news->image,
    ]);

    return response()->json([
        'message' => 'News updated successfully',
        'news' => $news->fresh(),
    ]);
}

    public function destroy($id)
    {
        News::findOrFail($id)->delete();

        return response()->json(['message' => 'Deleted']);
    }

    public function show($id)
    {
        $news = News::findOrFail($id);

        return Inertia::render('Site/NewsDetails', [
            'news' => $news
        ]);
    }



public function publicImage($id)
{
    $news = News::findOrFail($id);

    if (empty($news->image)) {
        abort(404, 'News image not found.');
    }

    $path = str_replace('\\', '/', $news->image);
    $path = ltrim($path, '/');

    $path = preg_replace('#^(public/)?storage/#i', '', $path);

    if (!Storage::disk('public')->exists($path)) {
        abort(404, 'Image file not found in storage.');
    }

    return Storage::disk('public')->response($path);
}


// public function publicImage($id)
// {
//     $news = News::findOrFail($id);

//     if (empty($news->image)) {
//         abort(404, 'News image not found.');
//     }

//     $path = preg_replace(
//         '#^/?storage/#',
//         '',
//         $news->image
//     );

//     if (!Storage::disk('public')->exists($path)) {
//         abort(404, 'Image file not found in storage.');
//     }

//     return Storage::disk('public')->response($path);
// }



public function publicNewsIndex()
{
    $news = News::latest()
        ->get()
        ->map(function ($item) {
            return [
                'id' => $item->id,
                'title' => $item->title,
                'date' => $item->date,
                'category' => $item->category,
                'summary' => $item->summary,
                'author' => $item->author,
                'image' => $item->image_url,
                'featured' => $item->featured,
                'read_time' => $item->read_time,
            ];
        });

    return response()->json([
        'data' => $news,
    ]);
}






}
