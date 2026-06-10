<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ImportLog extends Model
{
    protected $fillable = ['product_id','type','message'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class, 'upload_id');
    }
}
