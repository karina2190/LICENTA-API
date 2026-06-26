<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'image_path',
        'sale_price',
        'labor_cost',
        'indirect_costs',
    ];

    // Un produs aparține unei categorii (ex: Canapele Extensibile)[cite: 1]
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Relația Many-to-Many cu Materialele (Rețeta produsului)[cite: 1]
    public function materials()
    {
        return $this->belongsToMany(Material::class)
                    ->withPivot('quantity_needed') // Tragem și cantitatea necesară din tabelul de mijloc
                    ->withTimestamps();
    }
}