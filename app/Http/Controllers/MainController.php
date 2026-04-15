<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Post_attachment;

class MainController extends Controller
{
    // public function index() {
    //     $images = Post_attachment::latest()->get();
    //     return view('main.index', ['images' => $images]);
    // }

    // public function upload(Request $request){
    //     return $request->file('gambar')->store('post-images');
    //     $data = $request->validate([
    //         'storage_path' => 'image|file|max:5120'
    //     ]);

    //     if ($request->file('gambar'))
    //     {
    //         $data['storage_path'] = $request->file('gambar')->store('post-images');
    //     }

    //     Post_attachment::create($data);

    //     return redirect('/')->with('success', 'data berhasil ditambah');
    // }

    public function home()
    {
        return view('main.index');
    }
}
