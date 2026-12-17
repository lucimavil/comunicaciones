<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Encuesta extends Model {
    protected $table = 'encuestas';
    protected $fillable = ['sector_id', 'nombre', 'descripcion', 'estado', 'user_id'];
    // Se asigna únicamente desde una integración de confianza, no desde el formulario.
    protected $casts = ['id_externo' => 'integer'];
    public function sector() { return $this->belongsTo(EncuestaSector::class, 'sector_id'); }
    public function preguntas() {
        return $this->hasMany(EncuestaPregunta::class)->orderBy('orden');
    }
}
