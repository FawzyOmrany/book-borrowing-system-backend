<?php

namespace App\Http\Controllers;


use Illuminate\Http\Request;
use Illuminate\Http\Response ; 
use App\Models\User ; 
use Illuminate\Support\Facades\Storage ;
use Illuminate\Support\Facades\Hash ; 
use Illuminate\Validation\Rule ; 

class AuthController extends Controller
{
    public function register(Request $request ) {
        $fields = $request->validate([
            'username' => 'required|string|min:3|max:50' , 
            'phone_number' =>'required|string|unique:users,phone_number|regex:/^\+?[0-9]{7,15}$/' ,
            'password' => 'required|string|min:6|confirmed' , 
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048' , 

        ]) ; 
        
        $avatarPath = null ; 

        if ($request->hasFile('avatar')) {
            $avatarPath = $request->file('avatar')->store('avatars', 'public') ; 
        }


        $user = User::create([
            'username' => $fields['username'] , 
            'phone_number' => $fields['phone_number'] , 
            'password' => $fields['password'] , 
            'avatar_url' => $avatarPath , 
        ]) ; 

        $token = $user->createToken ('auth_token')->plainTextToken ; 

        return response()->json([
            'message'=>'Borrower registered successfully ' , 
            'data'=> [
                'token'=>$token ,
                'user' => [
                    'id'=>$user->id , 
                    'username'=>$user->username , 
                    'phone_number'=>$user->phone_number ,
                    'avatar_url' => $user->avatar_url ? $request->getSchemeAndHttpHost() . '/storage/' . ltrim($user->avatar_url, '/') :
                     null, 
                    'created_at'=>$user->created_at?->toIso8601String()  , 
                    
                ]
            ] 

    ], 201 ) ; 
    }

    public function login (Request $request ) {
        $fields = $request->validate([
             'phone_number' =>'required|string|regex:/^\+?[0-9]{7,15}$/' ,
             'password' => 'required|string' , 
        ]) ; 

        $user = User::where('phone_number', $fields['phone_number'])->first() ; 
        if (!$user || !Hash::check($fields['password'] , $user->password)) {
            return response()->json([
                'message'=>'Invalid credentials' ,

            ] , 401 ); 
        }
        
        $token = $user->createToken ('auth_token')->plainTextToken ; 

        return response()->json([
            'message'=>'login successfully ' , 
            'data'=> [
                'token'=>$token ,
                'user' => [
                    'id'=>$user->id , 
                    'username'=>$user->username , 
                    'phone_number'=>$user->phone_number ,
                    'avatar_url' => $user->avatar_url ? $request->getSchemeAndHttpHost() . '/storage/' . ltrim($user->avatar_url, '/') :
                     null, 
                    'created_at'=>$user->created_at?->toIso8601String()  , 
                    
                ]
            ] 
        ], 200 ) ; 
    }

    public function logout (Request $request ) {

        $token = $request->user()?->currentAccessToken() ; 

        if ($token && method_exists($token,'delete')) {
            $token->delete() ; 
        }

        return response()->json([
            'message'=> 'Logged out successfully' , 

        ],200) ; 

    }

    public function userInfo (Request $request ) {
        $user = $request->user() ; 

        return response()->json([
             'message'=>'user ' , 
             'data'=> [
                'user' => [
                    'id'=>$user->id , 
                    'username'=>$user->username , 
                    'phone_number'=>$user->phone_number ,
                    'avatar_url' => $user->avatar_url ? $request->getSchemeAndHttpHost() . '/storage/' . ltrim($user->avatar_url, '/') :
                     null, 
                    'role'=>$user->role , 
                    'created_at'=>$user->created_at?->toIso8601String()  , 
                    
                ]
            ] 
        ]) ; 
    }

    public function updateUser(Request $request)
    {
        $user = $request->user();

        $fields = $request->validate([
            'username' => ['sometimes', 'required', 'string', 'min:3', 'max:50'],
            'phone_number' => [
                'sometimes',
                'required',
                'string',
                'regex:/^\+?[0-9]{7,15}$/',
                Rule::unique('users', 'phone_number')->ignore($user->id),
            ],
            'current_password' => ['required_with:password', 'string'],
            'password' => ['sometimes', 'required', 'string', 'min:6', 'confirmed'],
            'avatar' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        // 1. Verify current_password when changing password
        if (!empty($fields['password'])) {
            if (
                empty($fields['current_password']) ||
                !Hash::check($fields['current_password'], $user->password)
            ) {
                return response()->json([
                    'message' => 'Current password is incorrect',
                ], 422);
            }
        }

        // 2. Handle avatar replacement if a new file is uploaded
        if ($request->hasFile('avatar')) {
            if ($user->avatar_url) {
                Storage::disk('public')->delete($user->avatar_url);
            }

            $fields['avatar_url'] = $request->file('avatar')->store('avatars', 'public');
        }

        // 3. Apply only validated fields that were actually provided
        if (array_key_exists('username', $fields)) {
            $user->username = $fields['username'];
        }

        if (array_key_exists('phone_number', $fields)) {
            $user->phone_number = $fields['phone_number'];
        }

        if (!empty($fields['password'])) {
            $user->password = $fields['password'];
        }

        if (array_key_exists('avatar_url', $fields)) {
            $user->avatar_url = $fields['avatar_url'];
        }

        $user->save();

        return response()->json([
            'message' => 'Profile updated successfully',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'phone_number' => $user->phone_number,
                    'avatar_url' => $user->avatar_url
                        ? $request->getSchemeAndHttpHost() . '/storage/' . ltrim($user->avatar_url, '/')
                        : null,
                    'role' => $user->role,
                    'created_at' => $user->created_at?->toIso8601String(),
                ],
            ],
        ], 200);
    }
}
