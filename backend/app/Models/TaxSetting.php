<?php

namespace App\Models;

use App\Enums\TaxStatus;
use Illuminate\Database\Eloquent\Model;

class TaxSetting extends Model
{
    protected $fillable = ['tax_status', 'vat_rate', 'updated_by_id'];

    protected function casts(): array
    {
        return ['tax_status' => TaxStatus::class, 'vat_rate' => 'decimal:2'];
    }
}
