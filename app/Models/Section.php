<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Section extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'department_id',
        'year_level',
        'max_students',
        'room'
    ];

    /**
     * @var list<string>
     */
    protected $appends = [
        'subjectIds',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class)->withTimestamps();
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(CourseClass::class, 'section_id');
    }

    /**
     * @return list<int>
     */
    public function getSubjectIdsAttribute(): array
    {
        // Use fully-qualified column to avoid ambiguous 'id' in join queries
        return $this->subjects()->pluck('subjects.id')->all();
    }
}
