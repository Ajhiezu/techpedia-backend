<?php
namespace App\Console\Commands;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
class CreateAdmin extends Command {
 protected $signature='techpedia:admin';
 protected $description='Create an administrator interactively; no default credentials are seeded.';
 public function handle(): int {
  $data=['name'=>$this->ask('Name'),'email'=>$this->ask('Email'),'password'=>$this->secret('Password (at least 12 characters)')];
  $validator=Validator::make($data,['name'=>'required|string|max:255','email'=>'required|email|max:255|unique:users,email','password'=>'required|string|min:12|max:1024']);
  if ($validator->fails()) { foreach ($validator->errors()->all() as $error) $this->error($error); return self::FAILURE; }
  $user=new User();$user->name=$data['name'];$user->email=$data['email'];$user->password=Hash::make($data['password']);$user->is_admin=true;$user->save();
  $this->info('Administrator created.');return self::SUCCESS;
 }
}
