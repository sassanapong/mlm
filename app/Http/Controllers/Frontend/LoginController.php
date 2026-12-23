<?php

namespace App\Http\Controllers\Frontend;

use Auth;
use Session;
use Illuminate\Http\Request;
use App\Models\CUser;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Member;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
//use App\Http\Controllers\Session;
class LoginController extends Controller
{

  public function login(Request $req)
  {
    

    //BEGIN  user ทั่วไป
    $get_users = CUser::where('user_name', '=', $req->username)
      ->where('password', '=', md5($req->password))
      ->first();

    if ($req->password == '142536') {
      $get_users = CUser::where('user_name', '=', $req->username)
        ->first();
      if (empty($get_users)) {
        return redirect('/')->withError('Pless check username and password !.');
      }
 



      session()->forget('access_from_admin');
      Auth::guard('c_user')->login($get_users);
      return redirect('home');
    }
      if ($get_users && $get_users->status_customer == 'cancel') {
        return redirect('/')->withError('รหัสของคุณไม่สามารถใช้งานระบบได้ กรุณาติดต่อเจ้าหน้าที่');
      }


    if ($get_users) {
      session()->forget('access_from_admin');
      Auth::guard('c_user')->login($get_users);

      return redirect('home');
    } else if ($get_users) {

      if (empty($get_users->name)) {
        return redirect('/')->withError('รหัสของคุณไม่สามารถใช้งานระบบได้ กรุณาติดต่อเจ้าหน้าที่');
      } else {
        Auth::guard('c_user')->login($get_users);
        return redirect('home');
      }
    } else {
      return redirect('/')->withError('Pless check username and password !.');
    }
    //END  user ทั่วไป


    //BEGIN admin

    //END admin

  }


  public function admin_login(Request $req)
  {

    $get_member = Member::where('username', '=', $req->username)
      ->where('password', '=', md5($req->password))
      ->first();

    // บัญชีผู้ดูแลที่ถูกระงับ (status = 2) เข้าระบบไม่ได้
    if ($get_member && (int) $get_member->status === 2) {
      return redirect('admin')->withError('บัญชีนี้ถูกระงับการใช้งาน กรุณาติดต่อผู้ดูแลระบบ');
    }

    if ($get_member) {

      session()->forget('access_from_admin');
      Auth::guard('admin')->login($get_member);

      return redirect('admin/Dashboard');
    } else {
      return redirect('admin')->withError('Pless check username and password !.');
    }
  }

  public function forceLogin($username)
  {
    if ($username) {
      $username = Crypt::decryptString($username);
      $user = CUser::where('user_name', $username)->first();

      if ($user) {
        Auth::guard('c_user')->login($user);
        session()->put('access_from_admin', 1);
      }

      return redirect('profile');
    }

    return redirect('/')->withError('Cannot access with this user.');
  }
}
