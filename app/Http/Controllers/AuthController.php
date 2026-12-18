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
    public function loginForm() { return view('auth.login', ['needsSetup' => ! User::exists()]); }
    public function login(Request $request)
    {
        // Form login memakai email; nama tetap diterima agar akun lama tidak terkunci.
        $input = $request->validate(['email'=>'nullable|string','name'=>'nullable|string',
            'pin'=>'required|string','role'=>'nullable|in:'.implode(',',Operations::ROLES)]);
        $identity = $input['email'] ?? $input['name'] ?? '';
        $user = User::where('email',$identity)->orWhere('name',$identity)->first();
        if (! $user || ! Hash::check($input['pin'],$user->password)) {
            return back()->withInput($request->except('pin'))
                ->withErrors(['email'=>'Email atau PIN tidak cocok.']);
        }
        if (! empty($input['role']) && $input['role'] !== $user->role) {
            return back()->withInput($request->except('pin'))
                ->withErrors(['email'=>'Divisi yang dipilih tidak sesuai akun ini.']);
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
