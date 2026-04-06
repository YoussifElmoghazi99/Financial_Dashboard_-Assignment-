<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // register Function
    public function register(Request $request){
        $request->validate([
           'name'      => 'required|string',
           'email'     => 'required|email|unique:users',
           'password'  => 'required|min:6|max:18|confirmed'
        ]);

        $user = User::create([
            'name'     =>$request->name,
            'email'    =>$request->email,
            'password' =>Hash::make($request->password),
            'role'     =>'viewer'
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user'    =>$user,
            'token'   =>$token
        ],201);
    }


    // Login Function
    public function login(Request $request){
        $request->validate([
            'email'    =>'required|email',
            'password' =>'required'
        ]);

        $user = User::where('email',$request->email)->first();

        if(!$user || !Hash::check($request->password , $user->password)){
            return response()->json(['message' => 'Invaild Data'] , 401);
        }

        if(!$user->is_active){
            return response()->json(['message' => 'Blocked Account'],403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user'   =>$user,
            'token'  =>$token
        ]);
    }   


    // Logout Function
    public function logout(Request $request){
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout Successfully']);
    }

    //Who is Login Now!!
    public function me(Request $request){
        return response()->json($request->user());
    }

}
