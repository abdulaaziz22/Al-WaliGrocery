<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Product extends Model { protected $fillable = ['name','category','barcode','unit','qty','cost','price','carton_qty','carton_price']; protected $casts = ['qty'=>'float','cost'=>'float','price'=>'float','carton_qty'=>'float','carton_price'=>'float']; }
