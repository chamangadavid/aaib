<?php

namespace App\Http\Controllers\Media;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use App\Models\Media\Press;
use Illuminate\Http\Request;
use Carbon\Carbon;

use Inertia\Inertia;

class PressController extends Controller
{
    
    public function GetPressReleases()
    {
        return Inertia::render('MyAAIB/Press/Index');
    }

    // GET all
    public function index(Request $request)
    {
        $search = $request->query('search');

        $presses = Press::when($search, function ($query, $search) {
                $query->where('title', 'like', "%{$search}%");
            })
            ->orderBy('date', 'desc')
            ->get();

        return response()->json(['presses' => $presses]);
    }

    // STORE
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'date' => 'required|date',
            'summary' => 'required',
            'pdf' => 'required|file|mimes:pdf'
        ]);

        $path = $request->file('pdf')->store('press', 'public');

        $press = Press::create([
            'title' => $request->title,
            'date' => $request->date,
            'summary' => $request->summary,
            'pdf' => $path
        ]);

        return response()->json([
            'message' => 'Press created successfully',
            'press' => $press
        ]);
    }

    // SHOW
    public function show($id)
    {
        return response()->json(Press::findOrFail($id));
    }

    // UPDATE
    public function update(Request $request, $id)
    {
        $press = Press::findOrFail($id);

        if ($request->hasFile('pdf')) {
            if ($press->pdf) {
                Storage::disk('public')->delete($press->pdf);
            }

            $path = $request->file('pdf')->store('press', 'public');
            $press->pdf = $path;
        }

        $press->update([
            'title' => $request->title,
            'date' => $request->date,
            'summary' => $request->summary,
        ]);

        return response()->json([
            'message' => 'Updated successfully',
            'press' => $press
        ]);
    }

    // DELETE
    public function destroy($id)
    {
        $press = Press::findOrFail($id);

        if ($press->pdf) {
            Storage::disk('public')->delete($press->pdf);
        }

        $press->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }

    public function download($id)
    {
        $press = Press::findOrFail($id);

        $filePath = storage_path('app/public/' . $press->pdf);

        if (!file_exists($filePath)) {
            abort(404);
        }

        return response()->download($filePath);
    }

    // public function publicIndex(Request $request)
    // {
    //     $search = $request->query('search');

    //     $presses = Press::when($search, function ($query, $search) {
    //             $query->where('title', 'like', "%{$search}%")
    //                 ->orWhere('summary', 'like', "%{$search}%");
    //         })
    //         ->orderBy('date', 'desc')
    //         ->get()
    //         ->map(function ($press) {
    //             return [
    //                 'id' => $press->id,
    //                 'title' => $press->title,
    //                 'date' => \Carbon\Carbon::parse($press->date)->format('F d, Y'),
    //                 'summary' => $press->summary,
    //                 'pdfLink' => asset('storage/' . $press->pdf),
    //             ];
    //         });

    //     return response()->json([
    //         'presses' => $presses
    //     ]);
    // }

    public function publicIndex(Request $request)
{
    $search = $request->query('search');

    $presses = Press::when($search, function ($query, $search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('summary', 'like', "%{$search}%");
            });
        })
        ->orderBy('date', 'desc')
        ->get()
        ->map(function ($press) {
            return [
                'id' => $press->id,
                'title' => $press->title,
                'date' => $press->date
                    ? Carbon::parse($press->date)->format('F d, Y')
                    : null,
                'summary' => $press->summary,
                'pdfLink' => $press->pdf
                    ? url('/public/presses/' . $press->id . '/download')
                    : null,
            ];
        });

    return response()->json([
        'presses' => $presses,
    ]);
}

    // PUBLIC PDF DOWNLOAD

    public function publicPreview($id)
    {
        $press = Press::findOrFail($id);

        if (empty($press->pdf)) {
            abort(404, 'No PDF is attached to this press release.');
        }

        // Handle paths saved as either "press/file.pdf" or "storage/press/file.pdf".
        $path = preg_replace('#^/?storage/#', '', $press->pdf);

        if (!Storage::disk('public')->exists($path)) {
            abort(404, 'Press release PDF not found in storage.');
        }

        return Storage::disk('public')->response(
            $path,
            basename($path),
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function publicDownload($id)
    {
        $press = Press::findOrFail($id);

        if (empty($press->pdf)) {
            abort(404, 'No PDF is attached to this press release.');
        }

        // Normalize the saved path.
        $path = preg_replace('#^/?storage/#', '', $press->pdf);

        // Confirm the file exists on Laravel's public storage disk.
        if (!Storage::disk('public')->exists($path)) {
            abort(404, 'Press release PDF not found in storage.');
        }

        return Storage::disk('public')->download(
            $path,
            basename($path),
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }



}
