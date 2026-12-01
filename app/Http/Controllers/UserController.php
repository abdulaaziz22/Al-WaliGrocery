<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private function rules(?User $u = null): array
    {
        return [
            'name' => 'required|string|max:100',
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($u?->id)],
            'password' => [$u ? 'nullable' : 'required', 'string', 'min:6'],
            'permissions' => 'nullable|array', 'permissions.*' => Rule::in(array_keys(User::PERMS)),
        ];
    }

    public function index()
    {
        return view('users.index', ['users' => User::orderByDesc('is_admin')->orderBy('name')->get()]);
    }

    public function create() { return view('users.form', ['user' => new User(['active' => true, 'permissions' => []])]); }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules());
        User::create(['name' => $d['name'], 'username' => $d['username'], 'email' => $d['username'].'@local.invalid', 'password' => $d['password'],
                      'is_admin' => $r->boolean('is_admin'), 'active' => true, 'permissions' => array_values($d['permissions'] ?? [])]);
        return redirect()->route('users.index')->with('ok', 'تم إنشاء المستخدم');
    }

    public function edit(User $user) { return view('users.form', compact('user')); }

    public function update(Request $r, User $user)
    {
        $d = $r->validate($this->rules($user));
        $admin = $r->boolean('is_admin'); $active = $r->boolean('active');
        if ($user->id === auth()->id()) { $admin = true; $active = true; }           // لا يعطّل المدير نفسه ولا يسحب صلاحيته
        if ($user->is_admin && (! $admin || ! $active)
            && User::where('is_admin', true)->where('active', true)->where('id', '!=', $user->id)->doesntExist())
            return back()->withInput()->withErrors(['name' => 'لا يمكن تعطيل آخر مدير أو إزالة صلاحية الإدارة عنه.']);

        $data = ['name' => $d['name'], 'username' => $d['username'], 'email' => $d['username'].'@local.invalid',
                 'is_admin' => $admin, 'active' => $active, 'permissions' => array_values($d['permissions'] ?? [])];
        if (! empty($d['password'])) $data['password'] = $d['password'];
        $user->update($data);
        return redirect()->route('users.index')->with('ok', 'تم حفظ المستخدم');
    }
}
