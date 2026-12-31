<?php

namespace App\Http\Controllers;

use App\Models\Technician;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TechnicianController extends Controller
{
    public function index(Request $request): View
    {
        $query = Technician::with('user');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%')
                ->orWhere('technician_code', 'like', '%'.$request->search.'%')
                ->orWhere('specialization', 'like', '%'.$request->search.'%');
        }

        $technicians = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('technicians.index', compact('technicians'));
    }

    public function create(): View
    {
        $users = User::orderBy('name')->get();

        return view('technicians.create', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'technician_code' => 'required|max:50|unique:technicians,technician_code',
            'name' => 'required|max:255',
            'phone' => 'nullable|max:30',
            'email' => 'nullable|email|max:255',
            'specialization' => 'nullable|max:100',
            'user_id' => 'nullable|exists:users,id',
            'status' => 'required|boolean',
        ]);

        Technician::create($validated);

        return redirect()
            ->route('technicians.index')
            ->with('success', 'Technician created successfully.');
    }

    public function show(Technician $technician): RedirectResponse
    {
        return redirect()->route('technicians.index');
    }

    public function edit(Technician $technician): View
    {
        $users = User::orderBy('name')->get();

        return view('technicians.edit', compact('technician', 'users'));
    }

    public function update(Request $request, Technician $technician): RedirectResponse
    {
        $validated = $request->validate([
            'technician_code' => 'required|max:50|unique:technicians,technician_code,'.$technician->id,
            'name' => 'required|max:255',
            'phone' => 'nullable|max:30',
            'email' => 'nullable|email|max:255',
            'specialization' => 'nullable|max:100',
            'user_id' => 'nullable|exists:users,id',
            'status' => 'required|boolean',
        ]);

        $technician->update($validated);

        return redirect()
            ->route('technicians.index')
            ->with('success', 'Technician updated successfully.');
    }

    public function destroy(Technician $technician): RedirectResponse
    {
        $technician->delete();

        return redirect()
            ->route('technicians.index')
            ->with('success', 'Technician deleted successfully.');
    }
}
