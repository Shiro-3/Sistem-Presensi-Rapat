<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RapatDokumen extends Model
{
    protected $table = 'rapat_dokumen';

    protected $fillable = ['rapat_id', 'jenis', 'path', 'mime', 'isi'];

    protected $hidden = ['isi'];
}
