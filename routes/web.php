<?php
use Illuminate\Support\Facades\Route;
// Both the frontend and API are served on the same origin. No permissive CORS is needed.
Route::get('/',fn()=>response()->file(base_path('../frontend/index.html')));
Route::get('/assets/{file}',function(string $file){
 abort_unless(preg_match('/^[a-zA-Z0-9._-]+\.(css|js|png)$/',$file),404);
 $path=base_path('../frontend/assets/'.$file);abort_unless(is_file($path),404);
 $mime=match(pathinfo($file,PATHINFO_EXTENSION)){'js'=>'application/javascript','css'=>'text/css','png'=>'image/png'};
 return response()->file($path,['Content-Type'=>$mime]);
});
Route::get('/content/site.json',fn()=>response()->file(base_path('../frontend/content/site.json'),['Content-Type'=>'application/json','Cache-Control'=>'no-cache']));
Route::get('/robots.txt',fn()=>response()->file(base_path('../frontend/robots.txt'),['Content-Type'=>'text/plain']));
