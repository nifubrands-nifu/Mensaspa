<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Staff;
use App\Models\StaffPermission;
use App\Services\AuditLogger;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Who may do what: editable roles, limits, and per-person exceptions. */
class AccessController extends Controller
{
    /** Group permissions for the matrix by the area they belong to. */
    public static function groups(): array
    {
        $names = ['pos' => 'Till and sales', 'appointments' => 'Appointments', 'customers' => 'Clients', 'services' => 'Services and rooms', 'staff' => 'Staff', 'attendance' => 'Clock in and out',
            'commissions' => 'Commission', 'payroll' => 'Payroll', 'wages' => 'Wages', 'expenses' => 'Expenses', 'inventory' => 'Inventory', 'stock' => 'Inventory', 'usage' => 'Product usage',
            'purchasing' => 'Purchasing', 'loyalty' => 'Loyalty', 'reports' => 'Reports', 'shifts' => 'Till shifts', 'audit' => 'Audit', 'settings' => 'System', 'payments' => 'System',
            'comms' => 'Communications', 'etims' => 'KRA eTIMS', 'mpesa' => 'M-Pesa', 'approvals' => 'Overrides', 'roles' => 'Access', 'security' => 'Access', 'my' => 'Own pages', 'devices' => 'Devices', 'sessions' => 'Treatment timers', 'rota' => 'Own pages', 'clients' => 'Own pages', 'feedback' => 'Customer feedback', 'leaderboard' => 'Leaderboard', 'operations' => 'Operations'];
        $out = [];
        foreach (config('spa.permissions') as $code => $label) {
            $out[$names[explode('.', $code)[0]] ?? 'Other'][$code] = $label;
        }

        return $out;
    }

    public function index()
    {
        $roles = Role::orderBy('id')->get();
        $counts = Staff::selectRaw('role, count(*) c')->groupBy('role')->pluck('c', 'role');

        return view('admin.access.index', ['roles' => $roles, 'counts' => $counts, 'groups' => self::groups(), 'overrides' => StaffPermission::with('staff:id,name')->get()->groupBy('staff_id')]);
    }

    public function create()
    {
        return view('admin.access.role', ['role' => new Role(['perms' => [], 'needs_clock_in' => true]), 'groups' => self::groups()]);
    }

    public function edit(Role $role)
    {
        return view('admin.access.role', ['role' => $role, 'groups' => self::groups()]);
    }

    public function store(Request $request)
    {
        $role = new Role;

        return $this->save($request, $role);
    }

    public function update(Request $request, Role $role)
    {
        return $this->save($request, $role);
    }

    private function save(Request $request, Role $role)
    {
        $d = $request->validate(['name' => 'required|string|max:60', 'perms' => 'nullable|array', 'perms.*' => 'string', 'max_discount_percent' => 'nullable|numeric|min:0|max:100', 'max_refund' => 'nullable|numeric|min:0', 'max_price_change' => 'nullable|numeric|min:0']);
        if ($role->slug === 'owner') {
            return back()->withErrors(['name' => 'The owner role always has every permission and cannot be edited.']);
        }
        $valid = array_keys(config('spa.permissions'));
        $perms = array_values(array_intersect($valid, (array) ($d['perms'] ?? [])));
        // you cannot hand out what you do not have yourself
        $me = $request->user();
        foreach ($perms as $p) {
            if (! $me->hasPerm($p) && ! in_array($p, (array) $role->perms, true)) {
                return back()->withErrors(['perms' => 'You cannot grant "'.config('spa.permissions.'.$p).'" because you do not have it yourself.'])->withInput();
            }
        }
        $role->fill([
            'name' => $d['name'], 'perms' => $perms, 'needs_clock_in' => $request->boolean('needs_clock_in'), 'backoffice' => $request->boolean('backoffice'),
            'max_discount_percent' => $request->filled('max_discount_percent') ? $d['max_discount_percent'] : null,
            'max_refund_cents' => $request->filled('max_refund') ? Money::toCents($d['max_refund']) : null,
            'max_price_override_cents' => $request->filled('max_price_change') ? Money::toCents($d['max_price_change']) : null,
        ]);
        if (! $role->exists) {
            $base = Str::slug($d['name'], '_') ?: 'role';
            $slug = $base;
            $i = 2;
            while (Role::where('slug', $slug)->exists()) {
                $slug = $base.'_'.$i++;
            }
            $role->slug = $slug;
        }
        $role->save();
        Role::forget();
        AuditLogger::log('role_saved', $role, ['perms' => count($perms)]);

        return redirect()->route('admin.access')->with('status', 'Role saved. It applies the next time each person acts.');
    }

    public function destroy(Role $role)
    {
        if ($role->is_system || Staff::where('role', $role->slug)->exists()) {
            return back()->withErrors(['role' => 'A role that people still have cannot be removed. Move them to another role first.']);
        }
        $role->delete();
        Role::forget();

        return redirect()->route('admin.access')->with('status', 'Role removed.');
    }

    /** One person: their role's permissions, with allow/deny exceptions. */
    public function person(int $id)
    {
        $s = Staff::findOrFail($id);

        return view('admin.access.person', ['s' => $s, 'groups' => self::groups(), 'ov' => $s->permOverrides(), 'role' => $s->roleModel()]);
    }

    public function savePerson(Request $request, int $id)
    {
        $s = Staff::findOrFail($id);
        if ($s->role === 'owner') {
            return back()->withErrors(['x' => 'The owner cannot be restricted.']);
        }
        $me = $request->user();
        $rows = [];
        foreach (config('spa.permissions') as $code => $label) {
            $v = $request->input('p.'.str_replace('.', '__', $code), 'default');
            if (in_array($v, ['allow', 'deny'], true)) {
                if ($v === 'allow' && ! $me->hasPerm($code) && ($s->permOverrides()[$code] ?? null) !== 'allow') {
                    return back()->withErrors(['x' => 'You cannot grant "'.$label.'" because you do not have it yourself.']);
                }
                $rows[$code] = $v;
            }
        }
        StaffPermission::where('staff_id', $s->id)->delete();
        foreach ($rows as $code => $v) {
            StaffPermission::create(['staff_id' => $s->id, 'perm' => $code, 'effect' => $v]);
        }
        AuditLogger::log('person_access_saved', $s, ['overrides' => $rows]);

        return back()->with('status', 'Saved. '.($rows ? count($rows).' exception(s) apply to '.$s->name.'.' : $s->name.' has exactly the permissions of the role.'));
    }
}
