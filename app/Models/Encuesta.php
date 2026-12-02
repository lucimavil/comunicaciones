<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Encuesta extends Model {
    protected $table = 'encuestas';
    protected $fillable = ['nombre', 'descripcion', 'estado', 'user_id'];
    public function preguntas() {
        return $this->hasMany(EncuestaPregunta::class)->orderBy('orden');
    }
}
