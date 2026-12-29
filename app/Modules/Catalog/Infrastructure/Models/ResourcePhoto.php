<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * @property string $id
 * @property string $resource_id
 * @property string $path
 */
class ResourcePhoto extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['resource_id', 'path'];

    public function url(): string
    {
        return Storage::disk((string) config('catalog.photo_disk'))->url($this->path);
    }
}
