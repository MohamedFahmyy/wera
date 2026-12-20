<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductTranslation extends Model
{
    use HasFactory;

    // Without this, ProductRepository's ProductTranslation::create() threw a mass-assignment
    // error, so saving a product with a name in another language failed.
    protected $guarded = ['id'];
}
