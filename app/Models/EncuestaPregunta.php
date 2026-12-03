<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class EncuestaPregunta extends Model {
    protected $table = 'encuesta_preguntas';
    protected $fillable = ['texto', 'tipo', 'obligatoria', 'orden', 'opciones'];
    protected $casts = ['opciones' => 'array', 'obligatoria' => 'boolean'];
}
