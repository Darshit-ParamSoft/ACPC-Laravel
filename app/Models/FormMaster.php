<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FormMaster extends Model
{
    use SoftDeletes;

    protected $table = 'form_master';

    protected $fillable = [
        'form_name',
        'module_id',
        'form_code',
        'form_icon',
        'menu_order',
        'controller_name',
        'action_name',
        'parent_id',
        'menu_type',
        'is_menu',
        'is_active',
        'action_id',
        'created_by'
    ];

    public function permissions()
    {
        return $this->hasMany(RoleFormPermission::class, 'form_id');
    }

    /**
     * Parent form (for submenu)
     */
    // FormMaster.php
    public function parent()
    {
        return $this->belongsTo(FormMaster::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(FormMaster::class, 'parent_id');
    }

    public function module()
    {
        return $this->belongsTo(ModuleDetails::class, 'module_id');
    }
}
