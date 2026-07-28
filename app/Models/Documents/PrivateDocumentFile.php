<?php

namespace App\Models\Documents;

use Illuminate\Database\Eloquent\Model;

class PrivateDocumentFile extends Model
{
    
protected $table = 'private_document_repository_files';

    protected $fillable = [
        'folder_id',
        'file_name',
        'file_path',
        'file_type',
        'file_size',
        'uploaded_by'
    ];

    public function folder()
    {
        return $this->belongsTo(PrivateDocumentFolder::class, 'folder_id');
    }
}
