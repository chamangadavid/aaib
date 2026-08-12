<?php

namespace App\Models\Videos;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ShortVideo extends Model
{
    
 protected $fillable = [

        'title',
        'description',
        'video_path',
        'thumbnail',
        'duration',
        'size',
        'mime_type',
        'uploaded_by'

    ];

    public function user()
    {
        return $this->belongsTo(User::class,'uploaded_by');
    }
}
