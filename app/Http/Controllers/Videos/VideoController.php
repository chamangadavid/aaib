<?php

namespace App\Http\Controllers\Videos;

use App\Http\Controllers\Controller;
use App\Models\Videos\ShortVideo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Inertia\Inertia;

class VideoController extends Controller
{
    
    public function GetVideos()
    {
        return Inertia::render('MyAAIB/Videos/Index');
    }

     /**
     * Return all uploaded videos
     */
    public function videos()
    {
        return response()->json(

            ShortVideo::latest()->get()

        );
    }

     /**
     * Upload Video
     */
    public function upload(Request $request)
    {
        $request->validate([

            'title' => 'required|string|max:255',

            'description' => 'nullable|string',

            'video' => 'required|file|mimes:mp4,mov,avi,webm,mkv|max:102400',

             'thumbnail'=>'nullable|image'

        ]);

        $video = $request->file('video');

        $path = $video->store(

            'videos',

            'public'

        );

        $thumbnailPath = null;

        if ($request->hasFile('thumbnail')) {

            $thumbnailPath = $request
                ->file('thumbnail')
                ->store(
                    'thumbnails',
                    'public'
                );

        }

        $shortVideo = ShortVideo::create([

            'title' => $request->title,

            'description' => $request->description,

            'video_path' => $path,

            'thumbnail' => $thumbnailPath,

            'duration' => $request->duration,

            'size' => $video->getSize(),

            'mime_type' => $video->getMimeType(),

            'uploaded_by' => Auth::id()

        ]);

        return response()->json([

            'success' => true,

            'message' => 'Video uploaded successfully.',

            'video' => $shortVideo

        ]);
    }

    /**
     * Rename Video
     */
    public function update(Request $request, ShortVideo $video)
    {
        $request->validate([

            'title' => 'required|max:255'

        ]);

        $video->update([

            'title' => $request->title

        ]);

        return response()->json([

            'success' => true,

            'message' => 'Video renamed successfully.'

        ]);
    }

    /**
     * Delete Video
     */
    public function delete(ShortVideo $video)
    {
        if (

            Storage::disk('public')->exists(

                $video->video_path

            )

        ) {

            Storage::disk('public')->delete(

                $video->video_path

            );

        }

        if (

            $video->thumbnail &&
            Storage::disk('public')->exists(

                $video->thumbnail

            )

        ) {

            Storage::disk('public')->delete(

                $video->thumbnail

            );

        }

        $video->delete();

        return response()->json([

            'success' => true,

            'message' => 'Video deleted successfully.'

        ]);
    }

     /**
     * Download Video
     */
    public function download(ShortVideo $video)
    {
        return Storage::disk('public')->download(

            $video->video_path,

            $video->title . '.' . pathinfo($video->video_path, PATHINFO_EXTENSION)

        );
    }

    /**
     * Public videos for website visitors
     */
    public function publicVideos()
    {
        $videos = ShortVideo::latest()->get()->map(function ($video) {

            return [
                'id' => $video->id,
                'title' => $video->title,
                'description' => $video->description,

                'video_url' => asset(
                    'storage/' . $video->video_path
                ),

                'thumbnail_url' => $video->thumbnail
                    ? asset('storage/' . $video->thumbnail)
                    : null,

                'duration' => $video->duration,
                'size' => $video->size,
                'mime_type' => $video->mime_type,
                'created_at' => $video->created_at,
            ];

        });

        return response()->json([
            'success' => true,
            'videos' => $videos,
        ]);
    }




}
