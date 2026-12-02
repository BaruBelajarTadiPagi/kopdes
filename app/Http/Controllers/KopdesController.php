<?php

namespace App\Http\Controllers;

use App\Models\Kopdes;
use Illuminate\Http\Request;

class KopdesController extends Controller
{
    public function index()
    {
        $kopdes = Kopdes::latest()->paginate(10);
        return view('kopdes.index', compact('kopdes'));
    }

    public function create()
    {
        return view('kopdes.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        Kopdes::create($validated);

        return redirect()->route('kopdes.index')->with('success', 'Kopdes berhasil ditambahkan.');
    }

    public function edit(Kopdes $kopde)
    {
        return view('kopdes.edit', ['kopdes' => $kopde]);
    }

    public function update(Request $request, Kopdes $kopde)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $kopde->update($validated);

        return redirect()->route('kopdes.index')->with('success', 'Kopdes berhasil diperbarui.');
    }

    public function destroy(Kopdes $kopde)
    {
        $kopde->delete();
        return redirect()->route('kopdes.index')->with('success', 'Kopdes berhasil dihapus.');
    }
}
