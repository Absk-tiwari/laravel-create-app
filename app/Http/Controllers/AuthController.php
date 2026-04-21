<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Hash, Log};

class AuthController extends Controller
{

    public function index() {
        if(Auth::user()== null) return redirect()->route('login');
        return view('dashboard');
    }

    public function login(Request $request) {
        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials)) {
            $currency = DB::table('currency')->where('status', true)->first('name')?->name;
            if($currency) {
                $currency = strtolower($currency) == 'euro'? '€ ': '₹ ';
                session()->put('currency', $currency);
            }
            return redirect()->route('dashboard')->with('success','Logged In Successfully!');
        }
        // dd(Session::all());
        session()->put('error','Invalid Credentials!');
        return back()->withErrors(['email' => 'Invalid credentials'])->onlyInput('email');
    }

    public function register(Request $request) {

        try {
            if(User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'created_at'=> now()
            ])) {
                return redirect()->route('login');
            }
        } catch (\Throwable $th) {
            Log::info('Register error: '.$th->getMessage() );
            return back()->with('error', 'Email already taken!');
        }
        return back()->with('error', 'Something went wrong!');
    }

    public function getUsers()
    {
        return User::where('type','cashier')->get();
    }

    public function delete($id)
    {
        if(User::find($id)->delete())
        {
            return ['status' => true];
        }
        return ['status' => false ];
    }

    public function create(Request $req)
    {
        if(User::create([
            'name' => '',
            'email' => $req->email,
            'type' => 'cashier',
            'password' => Hash::make('121212'),
            'created_at'=> now(),
            'verified' => false
        ])) {
            return ['status' => true];
        }
        return ['status' => false ];
    }

    public function cashierSetup(Request $req)
    {
        $user = User::find($req->id);

        if(Hash::check($req->password, $user->password)) {
            return ['status'=> false, 'message'=> 'Can\'t be the same password again!'];
        }
        if($user->update([
            'name' => $req->name,
            'password' => Hash::make($req->password),
            'verified' => true
        ]))
        {
            return [ 'status'=> true ];
        }

        return ['status'=>false ];
    }

    public function toggle(Request $req)
    {
        $cashier = User::find($req->id);
        if($cashier->update([
            'status' => $req->status
        ])){
            return ['status'=>true];
        }
        return ['status'=>false];
    }
}
