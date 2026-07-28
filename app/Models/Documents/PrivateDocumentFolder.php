<?php

namespace App\Models\Documents;

use Illuminate\Database\Eloquent\Model;

class PrivateDocumentFolder extends Model
{
    
    protected $table = 'private_document_repository_folders';

    protected $fillable = [
        'name',
        'created_by'
    ];

    public function files()
    {
        return $this->hasMany(PrivateDocumentFile::class,'folder_id');
    }
}
