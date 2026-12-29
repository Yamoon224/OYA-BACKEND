<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * A 360 degree panorama or a 3D model of a resource.
 *
 * @property string $id
 * @property string $resource_id
 * @property string $kind
 * @property string|null $label
 * @property string $path
 */
class ResourceView extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['resource_id', 'kind', 'label', 'path'];

    /** Served by the API, not by the web server: the viewer needs the CORS headers. */
    public function url(): string
    {
        return url("/api/v1/resources/{$this->resource_id}/views/{$this->id}");
    }
}
