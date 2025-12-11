<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'code',
        'description',
        'head_id',
    ];

    /**
     * The head of the department (a User, typically with role = 'teacher').
     */
    public function head(): BelongsTo
    {
        return $this->belongsTo(User::class, 'head_id');
    }

    /**
     * All users (students and teachers) belonging to this department.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Students in this department.
     */
    public function students(): HasMany
    {
        return $this->users()->where('role', 'student');
    }

    /**
     * Teachers in this department.
     */
    public function teachers(): HasMany
    {
        return $this->users()->where('role', 'instructor');
    }
}
