<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RFIDScan extends Model
{
    use HasFactory;

    protected $fillable = ['rfid', 'text'];  // Ensure you're saving the RFID and any relevant text

    public function user()
    {
        return $this->belongsTo(User::class);  // Link to the user model
    }
}
