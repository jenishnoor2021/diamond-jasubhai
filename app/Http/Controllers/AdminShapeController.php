<?php

namespace App\Http\Controllers;

use Validator;
use App\Models\Dimond;
use App\Models\Process;
use App\Models\Shape;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;

class AdminShapeController extends Controller
{
    /**
     * Display a listing of shapes and the add-shape form.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $shapes = Shape::orderBy('id', 'ASC')->get();
        return view('admin.shape.index', compact('shapes'));
    }

    /**
     * Store a newly created shape in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $name = trim((string) $request->name);
        $label = trim((string) $request->label);
        $request->merge([
            'name' => $name,
            'label' => $label !== '' ? $label : $name,
        ]);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:shapes,name',
            'label' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return Redirect::back()->withInput($request->all())->withErrors($validator);
        }

        Shape::create([
            'name' => $request->name,
            'label' => $request->label ?: $request->name,
            'is_active' => 1,
        ]);

        return redirect()->route('admin.shape.index')->with('success', "Add Record Successfully");
    }

    /**
     * Show the form for editing the specified shape.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $shape = Shape::findOrFail($id);
        return view('admin.shape.edit', compact('shape'));
    }

    /**
     * Update the specified shape in storage and propagate renames to diamonds/processes.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $shape = Shape::findOrFail($id);
        $oldName = $shape->name;

        $name = trim((string) $request->name);
        $label = trim((string) $request->label);
        $request->merge([
            'name' => $name,
            'label' => $label !== '' ? $label : $name,
        ]);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:shapes,name,' . $id,
            'label' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return Redirect::back()->withInput($request->all())->withErrors($validator);
        }

        // 'Round' is used directly in AdminProcessController rate calculation.
        if ($oldName === 'Round' && $name !== 'Round') {
            return Redirect::back()->withInput($request->all())->with('error', "Round shape name cannot be changed.");
        }

        DB::transaction(function () use ($shape, $oldName, $name, $request) {
            if ($oldName !== $name) {
                Dimond::where('shape', $oldName)->update(['shape' => $name]);
                Process::where('r_shape', $oldName)->update(['r_shape' => $name]);
            }

            $shape->update([
                'name' => $name,
                'label' => $request->label ?: $name,
            ]);
        });

        return redirect()->route('admin.shape.index')->with('success', "Update Record Successfully");
    }

    /**
     * Remove the specified shape from storage if not protected or in use.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $shape = Shape::findOrFail($id);

        if ($shape->name === 'Round') {
            return Redirect::back()->with('error', "Round shape cannot be deleted.");
        }

        if (Dimond::where('shape', $shape->name)->exists()) {
            return Redirect::back()->with('error', "This shape is used by existing diamonds. You can de-active it instead.");
        }

        $shape->delete();

        return Redirect::back()->with('success', "Delete Record Successfully");
    }

    /**
     * Toggle active status for a shape.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function shapeActive($id)
    {
        $shape = Shape::findOrFail($id);

        if ($shape->name === 'Round' && $shape->is_active == 1) {
            return Redirect::back()->with('error', "Round shape cannot be de-activated.");
        }

        $shape->is_active = $shape->is_active == 1 ? 0 : 1;
        $shape->save();

        return Redirect::back()->with('success', "Update Record Successfully");
    }
}
