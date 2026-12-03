<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class EncuestaSector extends Model {
    protected $table = 'encuesta_sectores';
    protected $casts = ['habilitado'=>'boolean'];
    protected $fillable = ['nombre','habilitado'];
}
