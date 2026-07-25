<?php

namespace App\Models;

use App\SmSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class Organization extends Model
{
    protected $fillable = [
        'name',
        'type',
        'parent_id',
        'active_status',
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function schools()
    {
        return $this->hasMany(SmSchool::class, 'organization_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'organization_user', 'organization_id', 'user_id')
            ->withPivot('access_level')
            ->withTimestamps();
    }

    /**
     * School IDs belonging to this org and descendant orgs (for future multi-city).
     */
    public function allSchoolIds(): array
    {
        $ids = [$this->id];
        $queue = [$this->id];
        while ($queue) {
            $parent = array_shift($queue);
            $children = self::where('parent_id', $parent)->pluck('id')->all();
            foreach ($children as $cid) {
                if (!in_array($cid, $ids, true)) {
                    $ids[] = $cid;
                    $queue[] = $cid;
                }
            }
        }

        return SmSchool::whereIn('organization_id', $ids)->pluck('id')->all();
    }
}
