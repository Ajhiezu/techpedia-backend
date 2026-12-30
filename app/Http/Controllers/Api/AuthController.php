<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Models\User;
class AuthController extends Controller {
 public function login(Request $request) {
  $data=$request->validate(['email'=>'required|email|max:255','password'=>'required|string|max:1024']);
  $user=User::where('email',$data['email'])->first();
  // A fixed bcrypt hash makes nonexistent-account requests perform a password check too.
  $valid=Hash::check($data['password'],$user?->password ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
  if (!$valid || !$user?->is_admin) throw ValidationException::withMessages(['email'=>'Invalid credentials.']);
  Auth::login($user); $request->session()->regenerate();
  return response()->json(['data'=>['id'=>$user->id,'name'=>$user->name,'email'=>$user->email]]);
 }
 public function logout(Request $request) {
  Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return response()->noContent();
 }
 public function me(Request $request) { return response()->json(['data'=>$request->user()->only('id','name','email')]); }
}
