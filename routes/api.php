<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\{AuthController,ContentController,PublicContentController,ContactController,MediaController};
use App\Http\Middleware\RequireAdmin;
Route::pattern('id','[0-9]+');
Route::prefix('v1')->middleware('throttle:public-api')->group(function () {
 Route::get('settings',[PublicContentController::class,'settings']);
 Route::post('contact',[ContactController::class,'store'])->middleware('throttle:inquiries');
 Route::get('{resource}',[PublicContentController::class,'index'])->whereIn('resource',['services','projects','posts','faqs','testimonials']);
 Route::get('{resource}/{slug}',[PublicContentController::class,'show'])->whereIn('resource',['services','projects','posts']);
 // Session authentication intentionally uses Laravel's web/CSRF middleware on same-origin admin endpoints.
 Route::prefix('admin')->middleware('web')->group(function () {
  Route::get('csrf',fn()=>response()->json(['token'=>csrf_token()]));
  Route::post('login',[AuthController::class,'login'])->middleware('throttle:admin-login');
  Route::middleware(['auth',RequireAdmin::class])->group(function () {
   Route::get('me',[AuthController::class,'me']);Route::post('logout',[AuthController::class,'logout']);
   Route::get('messages',[ContactController::class,'index']);Route::get('messages/{id}',[ContactController::class,'show']);
   Route::patch('messages/{id}',[ContactController::class,'update']);Route::post('messages/{id}/notes',[ContactController::class,'note']);Route::delete('messages/{id}',[ContactController::class,'destroy']);
   Route::get('media',[MediaController::class,'index']);Route::post('media',[MediaController::class,'store']);Route::delete('media/{id}',[MediaController::class,'destroy']);
   Route::get('content/{resource}',[ContentController::class,'index']);Route::post('content/{resource}',[ContentController::class,'store']);
   Route::get('content/{resource}/{id}',[ContentController::class,'show']);Route::put('content/{resource}/{id}',[ContentController::class,'update']);Route::delete('content/{resource}/{id}',[ContentController::class,'destroy']);
  });
 });
});
