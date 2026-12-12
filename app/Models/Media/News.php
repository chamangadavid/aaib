<?php

namespace App\Models\Media;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use App\Auditable;

class News extends Model
{
     use HasFactory, Auditable;
    
    protected $table = 'news';

    protected $fillable = [
        'title',
        'date',
        'category',
        'summary',
        'author',
        'image',
        'featured',
        'read_time'
    ];

     protected $casts = [
        'featured' => 'boolean',
        'date' => 'date',
    ];


protected $appends = ['image_url'];

public function getImageUrlAttribute(): ?string
{
    if (!$this->image) {
        return null;
    }

    $path = str_replace('\\', '/', $this->image);
    $path = ltrim($path, '/');

    $path = preg_replace('#^(public/)?storage/#i', '', $path);

    return asset('storage/' . $path);
}

   //  protected $appends = ['image_url'];

    /**
     * Return the public URL for the news image.
     */
   //  public function getImageUrlAttribute(): ?string
   //  {
   //      if (empty($this->image)) {
   //          return null;
   //      }

   //      // Normalize Windows-style separators.
   //      $path = str_replace('\\', '/', $this->image);
   //      $path = ltrim($path, '/');

   //      // Support older records that may contain a URL prefix.
   //      $path = preg_replace('#^(public/)?storage/#i', '', $path);
   //      $path = preg_replace('#^public/#i', '', $path);

   //      // Only generate a URL if the file exists on the public disk.
   //      if (!Storage::disk('public')->exists($path)) {
   //          return null;
   //      }

   //      return asset('storage/' . $path);
   //  }

    // Audit trail
    protected static function booted()
    {
        static::created(function ($model) {
            $model->audit('created', null, $model->toArray());
        });

        static::updated(function ($model) {
            $model->audit('updated', $model->getOriginal(), $model->getChanges());
        });

        static::deleted(function ($model) {
            $model->audit('deleted', $model->toArray(), null);
        });
    }

    //Trail Audit
   // protected static function booted()
   // {
   //    static::created(function ($model) {
   //       $model->audit('created', null, $model->toArray());
   //    });

   //    static::updated(function ($model) {
   //       $model->audit('updated', $model->getOriginal(), $model->getChanges());
   //    });

   //    static::deleted(function ($model) {
   //       $model->audit('deleted', $model->toArray(), null);
   //    });
   // }

}
