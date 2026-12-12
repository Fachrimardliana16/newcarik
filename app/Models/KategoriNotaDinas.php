<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KategoriNotaDinas extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function notaDinas()
    {
        return $this->hasMany(NotaDinas::class);
    }
}
