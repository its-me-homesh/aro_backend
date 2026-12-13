<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class EntityMedia extends Model
{
    use HasFactory;

    protected $connection = "pgsql";

    protected $fillable = [
        'entity_id',
        'media_id',
    ];

    public function media()
    {
        return $this->belongsTo(Media::class);
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }
}
