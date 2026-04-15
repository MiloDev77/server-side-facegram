<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
// use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Models\Post;
use App\Models\Post_attachment;
use App\Models\Follow;

class ApiMainController extends Controller
{
    // Post Controller
    public function postshow(Request $request)
    {
        try {
            $data = $request->validate([
                'size' => 'integer|min:1:',
                'page' => 'integer|min:0',
            ]);
        } catch (ValidationException $e) {
            return response()->json(["message" => "Invalid field", "error" => $e->errors()], 422);
        }

        $authUser = $request->user();
        $page = $data['page'] ?? 0;
        $size = $data['size'] ?? 10;

        $userfollow = Follow::where('follower_id', $authUser->id)
            ->where('is_accepted', 1)
            ->pluck('following_id');

        $post = Post::with(['attachment', 'user'])
            // ->where('deleted_at', null)
            ->whereNull('deleted_at')
            ->where(function ($query) use ($authUser, $userfollow) {
                $query
                    ->where('user_id', $authUser->id)
                    ->orWhereIn('user_id', $userfollow);
            })
            ->latest()
            ->skip($page * $size)
            ->take($size)
            ->get();

        return response()->json(["page" => $page, "size" => $size, "posts" => $post], 200);
    }

    public function poststore(Request $request)
    {
        try {
            $data = $request->validate([
                'caption' => 'required',
                'attachments' => 'required|array',
                'attachments.*' => 'image|mimes:jpg,jpeg,png,webp,gif'
            ]);
        } catch (ValidationException $e) {
            return response()->json(["message" => "Invalid field", "errors" => $e->errors()], 422);
        }

        // $data = Validator::make($request->all(), [
        //     'caption' => 'required',
        //     'attachments' => 'required|array',
        //     'attachments.*' => 'image|mimes:jpg,jpeg,png,webp,gif'
        // ]);

        // if ($data->fails()) {
        //     return response()->json(["message" => "Invalid field", "error" => $data->errors()], 422);
        // }

        $post = Post::create([
            'caption' => $data['caption'],
            'user_id' => $request->user()->id,
        ]);

        foreach ($data['attachments'] as $content) {
            $dir = $content->store('post-images');
            Post_attachment::create([
                'storage_path' => $dir,
                'post_id' => $post->id,
            ]);
        }

        return response()->json(["message" => "Create post success"], 201);
    }

    public function postdelete(Request $request, Post $post)
    {
        $postfind = Post::find($post->id);

        if (!$postfind) {
            return response()->json(["message" => "Post not found"], 404);
        }

        if ($request->user()->id !== $postfind->user_id) {
            return response()->json(["message" => "Forbidden Access"], 403);
        }

        $postfind->update(["deleted_at" => now()]);

        return response()->json(status: 204);
    }

    // Follow Controller
    public function follow(Request $request, string $username)
    {
        $authUser = $request->user();

        $targetUser = User::where('username', $username)->first();

        if (!$targetUser) {
            return response()->json(["message" => "User Not Found"], 404);
        }

        if ($authUser->id == $targetUser->id) {
            return response()->json(["message" => "You are not allowed to follow yourself"], 422);
        }

        $userFound = Follow::where('follower_id', $authUser->id)->where('following_id', $targetUser->id)->first();

        if ($userFound) {
            $status = $userFound->is_accepted ? "Following" : "Requested";
            return response()->json(["message" => "You are already followed", "status" => $status], 422);
        }

        $isTargetPrivate = $targetUser->is_private ? 0 : 1;

        Follow::create([
            'follower_id' => $authUser->id,
            'following_id' => $targetUser->id,
            'is_accepted' => $isTargetPrivate,
        ]);

        $status = $isTargetPrivate ? "Following" : "Requested";
        return response()->json(["message" => "Follow Success", "status" => $status], 200);
    }

    public function unfollow(Request $request, string $username)
    {
        $authUser = $request->user()->id;

        $targetUser = User::where('username', $username)->first();

        if (!$targetUser) {
            return response()->json(["message" => "User Not Found"], 404);
        }

        if ($authUser == $targetUser->id) {
            return response()->json(["message" => "You can't do that"], 422);
        }

        $userFollow = Follow::where('follower_id', $authUser)->where('following_id', $targetUser->id)->first();

        if ($userFollow) {
            $userFollow->delete();

            return response()->json(status: 204);
        }

        return response()->json(["message" => "You are not following the user"], 422);
    }

    public function getFollowingAuth(Request $request)
    {
        $userAuth = $request->user()->id;

        $getFollowingId = Follow::with('following')->where("follower_id", $userAuth)->get();
        if ($getFollowingId->isEmpty()) {
            return response()->json(["message" => "User Not Found"], 404);
        }

        $data = $getFollowingId->map(function ($userFollowing) {
            $user = $userFollowing->following;

            return [
                "id" => $user->id,
                "full_name" => $user->full_name,
                "username" => $user->username,
                "bio" => $user->bio,
                "is_private" => $user->is_private,
                "created_at" => $user->created_at->format('Y-m-d H:i:s'),
                "is_requested" => $userFollowing->is_accepted == 0,
            ];
        });

        return response()->json(["Following" => $data], 200);
    }

    public function getFollowerAuth(Request $request)
    {
        $userAuth = $request->user()->id;

        $getFollowerId = Follow::with('follower')->where("following_id", $userAuth)->get();
        if ($getFollowerId->isEmpty()) {
            return response()->json(["message" => "User Not Found"], 404);
        }

        $data = $getFollowerId->map(function ($userFollower) {
            $user = $userFollower->follower;

            return [
                "id" => $user->id,
                "full_name" => $user->full_name,
                "username" => $user->username,
                "bio" => $user->bio,
                "is_private" => $user->is_private,
                "created_at" => $user->created_at->format('Y-m-d H:i:s'),
                "is_requested" => $userFollower->is_accepted == 0,
            ];
        });

        return response()->json(["Follower" => $data], 200);
    }

    public function getFollowerUser(Request $request, string $username)
    {
        $targetUser = User::where('username', $username)->first();

        if (!$targetUser) {
            return response()->json(["message" => "User Not Found"], 404);
        }

        if ($targetUser->is_private == 1) {
            $userAuth = $request->user();
            $getInfoTarget = Follow::where('follower_id', $userAuth->id)->where('following_id', $targetUser->id)->first();

            if (!$getInfoTarget) {
                return response()->json(["message" => "This account is private account. You have to follow and get accepted by this user"], 422);
            }

            if ($getInfoTarget->is_accepted == 0) {
                return response()->json(["message" => "This account is private account. You have to get accepted by this user"], 422);
            }

            $getFollowerPriv = Follow::with('follower')->where("following_id", $targetUser->id)->get();

            if ($getFollowerPriv->isEmpty()) {
                return response()->json(["message" => "This user has not a follower"], 404);
            }

            $dataPriv = $getFollowerPriv->map(function ($userFollower) {
                $user = $userFollower->follower;

                return [
                    "id" => $user->id,
                    "full_name" => $user->full_name,
                    "username" => $user->username,
                    "bio" => $user->bio,
                    "is_private" => $user->is_private,
                    "created_at" => $user->created_at->format('Y-m-d H:i:s'),
                    "is_requested" => $userFollower->is_accepted == 0,
                ];
            });

            return response()->json(["Follower" => $dataPriv], 200);
        }

        $getFollowerId = Follow::with('follower')->where("following_id", $targetUser->id)->get();

        if ($getFollowerId->isEmpty()) {
            return response()->json(["message" => "This user has not a follower"], 404);
        }

        $data = $getFollowerId->map(function ($userFollower) {
            $user = $userFollower->follower;

            return [
                "id" => $user->id,
                "full_name" => $user->full_name,
                "username" => $user->username,
                "bio" => $user->bio,
                "is_private" => $user->is_private,
                "created_at" => $user->created_at->format('Y-m-d H:i:s'),
                "is_requested" => $userFollower->is_accepted == 0,
            ];
        });

        return response()->json(["Follower" => $data], 200);
    }

    public function getFollowingUser(Request $request, string $username)
    {
        $targetUser = User::where('username', $username)->first();

        if (!$targetUser) {
            return response()->json(["message" => "User Not Found"], 404);
        }

        if ($targetUser->is_private == 1) {
            $userAuth = $request->user();
            $getInfoTarget = Follow::where('follower_id', $userAuth->id)->where('following_id', $targetUser->id)->first();

            if (!$getInfoTarget) {
                return response()->json(["message" => "This account is private account. You have to follow and get accepted by this user"], 422);
            }

            if ($getInfoTarget->is_accepted == 0) {
                return response()->json(["message" => "This account is private account. You have to get accepted by this user"], 422);
            }

            $getFollowingPriv = Follow::with('following')->where("follower_id", $targetUser->id)->get();

            if ($getFollowingPriv->isEmpty()) {
                return response()->json(["message" => "This user is not following anyone"], 404);
            }

            $dataPriv = $getFollowingPriv->map(
                function ($userFollowing) {
                    $user = $userFollowing->following;

                    return [
                        "id" => $user->id,
                        "full_name" => $user->full_name,
                        "username" => $user->username,
                        "bio" => $user->bio,
                        "is_private" => $user->is_private,
                        "created_at" => $user->created_at->format('Y-m-d H:i:s'),
                        "is_requested" => $userFollowing->is_accepted == 0,
                    ];
                }
            );

            return response()->json(["Following" => $dataPriv], 200);
        }

        $getFollowingId = Follow::with('following')->where("follower_id", $targetUser->id)->get();

        if ($getFollowingId->isEmpty()) {
            return response()->json(["message" => "This user has not a follower"], 404);
        }

        $data = $getFollowingId->map(function ($userFollowing) {
            $user = $userFollowing->following;

            return [
                "id" => $user->id,
                "full_name" => $user->full_name,
                "username" => $user->username,
                "bio" => $user->bio,
                "is_private" => $user->is_private,
                "created_at" => $user->created_at->format('Y-m-d H:i:s'),
                "is_requested" => $userFollowing->is_accepted == 0,
            ];
        });

        return response()->json(["Following" => $data], 200);
    }

    public function accept(Request $request, string $username)
    {
        $authUser = $request->user();

        $targetUser = User::where('username', $username)->first();

        // return response()->json(["data" => $userFollow], 200);

        if (!$targetUser) {
            return response()->json(["message" => "User Not Found"], 404);
        }

        if ($authUser->id == $targetUser->id) {
            return response()->json(["message" => "You can't do like that"], 422);
        }

        if ($authUser->is_private == 0) {
            return response()->json(["message" => "You're account is not private. You can't do the request"], 422);
        }

        $userFollow = Follow::where('follower_id', $targetUser->id)->where('following_id', $authUser->id)->first();
        if (!$userFollow) {
            return response()->json(["message" => "The user is not following you"], 422);
        }

        if ($userFollow->is_accepted == 1) {
            return response()->json(["message" => "Follow Request is already accepted"], 422);
        }

        Follow::where('follower_id', $targetUser->id)->where('following_id', $authUser->id)->update([
            'is_accepted' => 1,
        ]);

        return response()->json(["message" => "Follow request accepted"], 200);
    }

    // Get Account
    public function getalluser(Request $request)
    {
        $authUser = $request->user();

        $notFollowId = Follow::where('follower_id', $authUser->id)->pluck('following_id');
        $getUserId = User::whereNotIn('id', $notFollowId)
            ->where('id', '!=', $authUser->id)
            ->orderBy('username', 'ASC')
            ->get();

        if (!$getUserId) {
            return response()->json(["message" => "No account created again"], 422);
        }

        return response()->json(["users" => $getUserId], 200);
    }

    public function getdetailuser(Request $request, string $username)
    {
        $userAuth = $request->user();

        $targetUser = User::where('username', $username)->first();

        // 1. Apakah ada akunnya?
        if (!$targetUser) {
            return response()->json(["message" => "User Not Found"], 404);
        }

        // 2. Cek apakah akun sendiri atau tidak
        $isyouraccount = $targetUser->id === $userAuth->id;

        $followinfo = Follow::where('follower_id', $userAuth->id)->where('following_id', $targetUser->id)->first();

        // 3. Cek status follownya
        $statusFollow = "";
        if (!$followinfo) {
            $statusFollow = "not-following";
        } else if ($followinfo->is_accepted == 0) {
            $statusFollow = "requested";
        } else {
            $statusFollow = "following";
        }

        // 4. Cek jumlah postingan dan followernya
        $postCount = Post::whereNull('deleted_at')->where('user_id', $targetUser->id)->count();
        $followerCount = Follow::where('following_id', $targetUser->id)->where('is_accepted', 1)->count();
        $followingCount = Follow::where('follower_id', $targetUser->id)->where('is_accepted', 1)->count();

        // 5. Kondisi post yang boleh ditampilkan, kalo akun sendiri boleh ATAU akun publik ATAU akun private yang sudah difollow
        $isaccepted = $isyouraccount || $targetUser->is_private == 0 || $statusFollow == "following";


        // return response()->json(["post" => $post], 200);

        // 6. Tampilkan post bila syarat terpenuhi
        $post = [];
        if ($isaccepted) {
            $postUser = $targetUser->post()->with('attachment')->latest()->get();

            $post = $postUser->map(function ($postData) {
                return [
                    "id" => $postData->id,
                    "caption" => $postData->caption,
                    "created_at" => $postData->created_at->format('Y-m-d H:i:s'),
                    "deleted_at" => $postData->deleted_at,
                    // "attachments" => [
                    //     "id" => $postData->attachment->id,
                    //     "storage_path" => $postData->attachment->storage_path,
                    // ],
                    "attachments" => $postData->attachment->map(function ($dataAttachment) {
                        return [
                            "id" => $dataAttachment->id,
                            "storage_path" => $dataAttachment->storage_path,
                        ];
                    }),
                ];
            });

            // $postUser = $targetUser->post()->with('attachment')->latest()->get();

            // $post = $postUser->map(function ($postData) {
            //     return [
            //         "id" => $postData->id,
            //         "caption" => $postData->caption,
            //         "created_at" => $postData->created_at->format('Y-m-d H:i:s'),
            //         "deleted_at" => $postData->deleted_at,
            //         "atttachments" => [
            //             "id" => $postData->attachment->id,
            //             "storage_path" => $postData->attachment->storage_path,
            //         ],
            //     ];
            // });
        }

        return response()->json(["account" => [
            "id" => $targetUser->id,
            "full_name" => $targetUser->full_name,
            "bio" => $targetUser->bio,
            "is_private" => $targetUser->is_private,
            "created_at" => $targetUser->created_at->format('Y-m-d H:i:s'),
            "is_your_account" => $isyouraccount,
            "following_status" => $statusFollow,
            "posts_count" => $postCount,
            "followers_count" => $followerCount,
            "following_count" => $followingCount,
            "posts" => $isaccepted ? $post : [],
        ]], 200);
    }

    /* public function getdetailuser(Request $request, string $username)
    {
        $targetUser = User::where('username', $username)->first();

        if (!$targetUser) {
            return response()->json(["message" => "User Not Found"], 404);
        }

        if ($targetUser->is_private == 1) {
            $authUser = $request->user();
            if ($targetUser->id == $authUser->id) {
                $dataAuth = $authUser->load(['post', 'followers', 'followings']);
                return response()->json(["account" => [
                    "id" => $dataAuth->id,
                    "full_name" => $dataAuth->full_name,
                    "bio" => $dataAuth->bio,
                    "is_private" => $dataAuth->is_private,
                    "created_at" => $dataAuth->created_at->format('Y-m-d H:i:s'),
                    "is_your_account" => $dataAuth->id == $authUser->id,
                    "posts_count" => $dataAuth->post->count(),
                    "followers_count" => $dataAuth->followers->count(),
                    "following_count" => $dataAuth->followings->count(),
                ]], 200);
            }

            $getInfoFollow = Follow::where('follower_id', $authUser->id)->where('following_id', $targetUser->id)->first();

            $following_status = '';
            if (!$getInfoFollow) {
                $following_status = "not-following";
            } else if ($getInfoFollow->is_accepted == 0) {
                $following_status = "requested";
            } else if ($getInfoFollow->is_accepted == 1) {
                $following_status = "following";
            }

            if (!$getInfoFollow || $getInfoFollow->is_accepted == 0) {
                $dataUser = User::with(['followers', 'followings', 'post'])->where('id', $targetUser->id)->get();
                // return response()->json(["data" => $dataUser], 200);
                $dataPriv = $dataUser->map(function ($user) use ($authUser, $following_status) {

                    return [
                        "id" => $user->id,
                        "full_name" => $user->full_name,
                        "bio" => $user->bio,
                        "is_private" => $user->is_private,
                        "created_at" => $user->created_at->format('Y-m-d H:i:s'),
                        "is_your_account" => $user->id == $authUser->id,
                        "following_status" => $following_status,
                        "posts_count" => $user->post->count(),
                        "followers_count" => $user->followers->count(),
                        "following_count" => $user->followings->count(),
                    ];
                });
                return response()->json(["Account" => $dataPriv], 200);
            }


            $dataPostTarget = Post::with('attachment')
                // ->whereNull('deleted_at')
                ->where('user_id', $targetUser->id)
                ->latest()
                ->get();
            $dataPostMaping = $dataPostTarget->map(function ($post) {
                return [
                    "id" => $post->id,
                    "caption" => $post->caption,
                    "created_at" => $post->created_at->format('Y-m-d H:i:s'),
                    "deleted_at" => $post->deleted_at,
                    "attachments" => [
                        "id" => $post->attachment->id,
                        "storage_path" => $post->attachment->storage_path,
                    ],
                ];
            });
            return response()->json(["post" => $dataPostMaping], 200);

            $dataTarget = User::with(['followers', 'followings', 'post'])
                ->where('id', $targetUser->id)
                ->get();
            $dataUserAccepted = $dataTarget->map(function ($user) use ($authUser, $following_status, $dataPostMaping) {
                return [
                    "id" => $user->id,
                    "full_name" => $user->full_name,
                    "bio" => $user->bio,
                    "is_private" => $user->is_private,
                    "created_at" => $user->created_at->format('Y-m-d H:i:s'),
                    "is_your_account" => $user->id == $authUser->id,
                    "following_status" => $following_status,
                    "posts_count" => $user->post->count(),
                    "followers_count" => $user->followers->count(),
                    "following_count" => $user->followings->count(),
                    "posts" => $dataPostMaping,
                ];
            });
            return response()->json(["Account" => $dataUserAccepted], 200);

            return response()->json([], 200);
        }
    } */
}
