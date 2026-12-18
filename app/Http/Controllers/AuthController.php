<?php
namespace App\Http\Controllers;
use App\Domain\Operations;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
class AuthController extends Controller
{
    public function setupForm()
    {
        if (User::exists()) return redirect()->route('login');
        return view('auth.setup');
    }
    public function setup(Request $request)
    {
        if (User::exists()) return redirect()->route('login');
        $input = $request->validate(['name'=>'required|string','pin'=>'required|string|min:4']);
        $user = User::create(['name'=>$input['name'],'email'=>strtolower(preg_replace('/[^a-z0-9]+/i','.', $input['name'])).'@mertani.local',
            'password'=>Hash::make($input['pin']),'role'=>'manajemen']);
        session(['user_id'=>$user->id]);
        Operations::audit($user,'setup','akun Manajemen pertama');
        return redirect()->route('dashboard');
    }
    public function loginForm() { return view('auth.login'); }
    public function login(Request $request)
    {
        $input = $request->validate(['name'=>'required|string','pin'=>'required|string']);
        $user = User::where('name',$input['name'])->first();
        if (! $user || ! Hash::check($input['pin'],$user->password)) {
            return back()->withErrors(['name'=>'Nama atau PIN salah.']);
        }
        session(['user_id'=>$user->id]);
        return redirect()->route('dashboard');
    }
    public function logout() { session()->forget('user_id'); return redirect()->route('login'); }
    public function storeAccount(Request $request)
    {
        $actor = $request->attributes->get('divisionUser');
        abort_unless($actor->role==='manajemen',403);
        $input = $request->validate(['name'=>'required|string','pin'=>'required|string|min:4',
            'role'=>'required|in:'.implode(',',Operations::ROLES)]);
        User::create(['name'=>$input['name'],'email'=>strtolower(preg_replace('/[^a-z0-9]+/i','.', $input['name'])).'@mertani.local',
            'password'=>Hash::make($input['pin']),'role'=>$input['role']]);
        Operations::audit($actor,'account.create',"{$input['name']} {$input['role']}");
        return back()->with('ok','Akun divisi dibuat.');
    }
}
