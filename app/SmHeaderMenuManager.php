<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmHeaderMenuManager extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function childs()
    {
        // Do not eager-load nested childs here (can recurse forever on bad parent_id data).
        // Always constrain by school so cloned menus that still point at another
        // school's parent ids cannot leak into the public navbar.
        return $this->hasMany(SmHeaderMenuManager::class, 'parent_id', 'id')
            ->when($this->school_id, function ($query) {
                $query->where('school_id', $this->school_id);
            })
            ->orderBy('position');
    }

}
