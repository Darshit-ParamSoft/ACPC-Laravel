<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailMaster extends Model
{
    use HasFactory;

    protected $table = 'email_masters';  // Define custom table name if needed
    protected $primaryKey = 'id';  // Default primary key is `id`, you can change it if necessary

    // If you want to disable automatic timestamps, uncomment the line below:
    // public $timestamps = false;

    protected $fillable = ['email', 'appPassword', 'smtpPort', 'smtpServer', 'isActive', 'createdBy', 'createdDate', 'updateDate', 'lastModify'];


    // You can also define guarded if you prefer to use guarded instead of fillable
    // protected $guarded = ['id'];
}
