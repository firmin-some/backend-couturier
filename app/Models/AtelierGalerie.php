<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AtelierGalerie extends Model
{
    protected $table = 'atelier_galeries';

    protected $fillable = ['atelier_id', 'image', 'legende'];

    public function atelier()
    {
        return $this->belongsTo(Atelier::class, 'atelier_id');
    }
}