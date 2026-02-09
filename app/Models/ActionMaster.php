<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ActionMaster extends Model
{
    use HasFactory;
    use SoftDeletes;


    // Define the table name explicitly if it's not the plural form of the model name
    protected $table = 'action_masters';

    // Define the primary key if it's not the default 'id'
    protected $primaryKey = 'id';

    // Specify the fields that are mass assignable
    protected $fillable = [
        'name',
        'is_active',
        'created_by',
    ];

    // Optional: Automatically capitalize the action_name before saving
    public static function boot()
    {
        parent::boot();

        static::creating(function ($action) {
            $action->name = strtoupper($action->name);
        });
    }
}
