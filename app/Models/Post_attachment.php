<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Post;

class Post_attachment extends Model
{
    use HasApiTokens;

    protected $fillable = ['storage_path', 'post_id'];
    public $timestamps = false;

    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}
