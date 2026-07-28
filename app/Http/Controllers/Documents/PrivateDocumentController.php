<?php

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Documents\PrivateDocumentFolder;
use App\Models\Documents\PrivateDocumentFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class PrivateDocumentController extends Controller
{
    
    public function GetPrivateDocuments()
    {
        return Inertia::render('MyAAIB/PrivateDocuments/Index');
    }

    //Create folder
    public function createFolder(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255'
        ]);

        $folder = PrivateDocumentFolder::create([
            'name' => $request->name,
            'created_by' => Auth::id()
        ]);

        return response()->json([
            'message' => 'Folder created successfully.',
            'folder' => $folder
        ]);
    }

    //load all folders
    public function folders()
    {
        return response()->json(

            PrivateDocumentFolder::latest()->get()

        );
    }

    //Open folders
    public function openFolder(PrivateDocumentFolder $folder)
    {
        return response()->json(

            $folder->files()->latest()->get()

        );
    }

    //Upload files
    public function upload(Request $request)
    {
        $request->validate([
            'folder_id' => 'required|exists:private_document_repository_folders,id',
            'file' => 'required|file|max:51200'
        ]);

        $uploadedFile = $request->file('file');
        $path = $uploadedFile->store('private_documents', 'public');

        $file = PrivateDocumentFile::create([
            'folder_id' => $request->folder_id,
            'file_name' => $uploadedFile->getClientOriginalName(),
            'file_path' => $path,
            'file_type' => $uploadedFile->getClientMimeType(),
            'file_size' => $uploadedFile->getSize(),
            'uploaded_by' => Auth::id()

        ]);

        return response()->json([
            'message' => 'Uploaded successfully.',
            'file' => $file
        ]);
    }

    //Download
    public function download(PrivateDocumentFile $file)
    {
        return Storage::disk('public')
             ->download($file->file_path, $file->file_name);
    }

    //Preview
    public function preview(PrivateDocumentFile $file)
    {
        $path = storage_path('app/public/' . $file->file_path);

        return response()->file($path);
    }

    //delete files
    public function deleteFile(PrivateDocumentFile $file)
    {
        if (Storage::disk('public')->exists($file->file_path)) {
            Storage::disk('public')->delete($file->file_path);
        }

        $file->delete();

        return response()->json([
            'message' => 'File deleted successfully.'
        ]);
    }

    //folder deletion
    //preventing deletion if the folder contains files, as it's safer than automatically deleting everything.
    public function deleteFolder(PrivateDocumentFolder $folder)
    {
        if ($folder->files()->count()) {

            return response()->json([
                'message' => 'Folder is not empty.'
            ], 422);

        }

        $folder->delete();

        return response()->json([
            'message' => 'Folder deleted successfully.'
        ]);
    }

    //Renaming folder
    public function renameFolder(Request $request, PrivateDocumentFolder $folder)
    {
        $request->validate([
            'name' => 'required|max:255'
        ]);

        $folder->update([
            'name' => $request->name
        ]);

        return response()->json([
            'message' => 'Folder renamed.'
        ]);
    }

    //Rename a file
    public function renameFile(Request $request, PrivateDocumentFile $file)
    {
        $request->validate([
            'file_name' => 'required|max:255'
        ]);

        $file->update([
            'file_name' => $request->file_name
        ]);

        return response()->json([
            'message' => 'File renamed.'
        ]);
    }






}
