<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoleFormPermission extends Model
{
    use SoftDeletes;

    protected $table = 'role_form_permissions';

    protected $fillable = [
        'role_id',
        'form_id',
        'can_view',
        'can_add',
        'can_edit',
        'can_delete',
        'can_full',
        'can_print',
        'is_active',
        'created_by'
    ];

    public function form()
    {
        return $this->belongsTo(FormMaster::class, 'form_id', 'id');
    }
}
