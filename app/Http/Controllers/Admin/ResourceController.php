<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Resource;
use App\Admin\Resources\Registry;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;

/** One controller for every plain list + form in the back office. What each screen holds is described in app/Admin/Resources. */
class ResourceController extends Controller
{
    private function res(string $slug): Resource
    {
        $r = Registry::get($slug);
        abort_unless(auth()->user()->hasPerm($r->perm()), 403, 'You are not allowed to open this page.');

        return $r;
    }

    public function index(Request $request, string $resource)
    {
        $r = $this->res($resource);
        $q = $r->query()->with($r->with());
        if ($term = trim((string) $request->input('q', ''))) {
            $q->where(function ($w) use ($r, $term) {
                foreach ($r->search() as $c) {
                    $w->orWhere($c, 'like', '%'.$term.'%');
                }
            });
        }
        if ($request->filled('status') && Schema::hasColumn((new ($r->model()))->getTable(), 'status')) {
            $q->where('status', $request->input('status'));
        }
        if ($request->input('active') === '0') {
            $q->where('active', false);
        }
        $rows = $r->order($q)->paginate(25)->withQueryString();

        return view('admin.resource.index', ['r' => $r, 'slug' => $resource, 'rows' => $rows, 'term' => $term]);
    }

    public function create(string $resource)
    {
        $r = $this->res($resource);

        return view('admin.resource.form', ['r' => $r, 'slug' => $resource, 'm' => null, 'fields' => $r->fields(null)]);
    }

    public function edit(string $resource, int $id)
    {
        $r = $this->res($resource);
        $m = ($r->model())::withoutGlobalScopes()->findOrFail($id);

        return view('admin.resource.form', ['r' => $r, 'slug' => $resource, 'm' => $m, 'fields' => $r->fields($m)]);
    }

    public function store(Request $request, string $resource)
    {
        $r = $this->res($resource);

        return $this->persist($request, $r, $resource, null);
    }

    public function update(Request $request, string $resource, int $id)
    {
        $r = $this->res($resource);
        $m = ($r->model())::findOrFail($id);

        return $this->persist($request, $r, $resource, $m);
    }

    private function persist(Request $request, Resource $r, string $slug, ?Model $m)
    {
        $fields = $r->fields($m);
        $request->validate($r->rules($m));

        $data = [];
        foreach ($fields as $f) {
            $name = $f['name'];
            $col = $f['column'] ?? $name;
            switch ($f['type']) {
                case 'checkbox':
                    $data[$col] = $request->boolean($name);
                    break;
                case 'money':
                    if ($request->has($name)) {
                        $data[$col] = Money::toCents($request->input($name));
                    }
                    break;
                case 'multi_relation':
                    $data[$name] = array_values(array_unique(array_map('intval', $request->input($name, []))));
                    break;
                case 'file':
                    if ($request->hasFile($name)) {
                        $data[$col] = $request->file($name)->store('uploads', 'public');
                    }
                    break;
                default:
                    if ($request->has($name)) {
                        $v = $request->input($name);
                        $data[$col] = $v === '' && ($f['type'] === 'number' || ! empty($f['nullable'])) ? null : $v;
                    }
            }
        }
        $data = $r->prepare($data, $m);
        $save = Arr::only($data, Schema::getColumnListing((new ($r->model()))->getTable()));

        $created = ! $m;
        if ($m) {
            $m->update($save);
        } else {
            $m = ($r->model())::create($save);
        }
        $r->saved($m, $data, $created);
        AuditLogger::log(($created ? 'created_' : 'updated_').$slug, $m, ['name' => $m->name ?? $m->description ?? null]);

        return redirect()->route('admin.resource.index', $slug)->with('status', $r->singular().' saved.');
    }

    public function destroy(string $resource, int $id)
    {
        $r = $this->res($resource);
        $m = ($r->model())::findOrFail($id);
        if ($why = $r->canDelete($m)) {
            return back()->withErrors(['delete' => $why]);
        }
        try {
            $m->delete();
        } catch (QueryException) {
            return back()->withErrors(['delete' => 'This is used elsewhere and cannot be removed. Mark it inactive instead.']);
        }
        AuditLogger::log('deleted_'.$resource, $m);

        return redirect()->route('admin.resource.index', $resource)->with('status', $r->singular().' removed.');
    }
}
