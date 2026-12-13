<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TldCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TldRequest;
use App\Models\OrderItem;
use App\Models\Tld;

class TldController extends Controller
{
    public function index()
    {
        return view('admin.tlds.index', [
            'tlds' => Tld::ordered()->get(),
            'categories' => TldCategory::cases(),
        ]);
    }

    public function store(TldRequest $request)
    {
        $tld = Tld::create($request->validated());

        return redirect()->route('admin.tlds.index')->with('success', 'Extensión .'.$tld->tld.' creada.');
    }

    public function update(TldRequest $request, Tld $tld)
    {
        $tld->update($request->validated());

        return redirect()->route('admin.tlds.index')->with('success', 'Extensión .'.$tld->tld.' actualizada.');
    }

    public function toggle(Tld $tld)
    {
        $tld->update(['is_active' => ! $tld->is_active]);

        return back()->with('success', '.'.$tld->tld.' '.($tld->is_active ? 'activada' : 'desactivada').'.');
    }

    public function destroy(Tld $tld)
    {
        if (OrderItem::where('tld_id', $tld->id)->exists()) {
            return back()->with('error', '.'.$tld->tld.' tiene órdenes asociadas: desactívala en lugar de eliminarla.');
        }

        $name = $tld->tld;
        $tld->delete();

        return redirect()->route('admin.tlds.index')->with('success', 'Extensión .'.$name.' eliminada.');
    }
}
