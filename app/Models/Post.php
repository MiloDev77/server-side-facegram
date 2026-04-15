<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Post_attachment;
use App\Models\User;

class Post extends Model
{
    use HasApiTokens;

    protected $fillable = ['caption', 'user_id'];

    public function attachment()
    {
        return $this->hasMany(Post_attachment::class, 'post_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
