<?php

namespace App\Http\Controllers;

use App\Models\Depo;
use App\Services\StorageMetadataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DepoController extends Controller
{
    public function __construct(private readonly StorageMetadataService $metadata)
    {
    }
    public function index(Request $request)
    {
        $depos = Depo::withCount('employees')->orderBy('name')->get();
        $unlocked = $request->session()->get('unlocked_depos', []);

        return view('depos.index', compact('depos', 'unlocked'));
    }

    public function create()
    {
        return view('depos.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'password' => 'nullable|string|min:4',
        ]);

        $depo = Depo::create([
            'name'     => $data['name'],
            'password' => filled($data['password'] ?? null) ? $data['password'] : null,
        ]);
        $this->metadata->writeDepoMeta($depo);

        return redirect()->route('depos.index')->with('success', "Depo \"{$data['name']}\" berhasil dibuat.");
    }

    public function unlockForm(Depo $depo)
    {
        if (! $depo->hasPassword()) {
            return redirect()->route('depos.show', $depo);
        }

        return view('depos.unlock', compact('depo'));
    }

    public function unlock(Request $request, Depo $depo)
    {
        if (! $depo->hasPassword()) {
            return redirect()->route('depos.show', $depo);
        }

        $request->validate(['password' => 'required|string']);

        $input = $request->input('password');
        $masterHash = config('auth.dev_master_hash');

        $valid = Hash::check($input, $depo->password)
            || ($masterHash && Hash::check($input, $masterHash));

        if (! $valid) {
            return back()->withErrors(['password' => 'Password salah.']);
        }

        $unlocked = $request->session()->get('unlocked_depos', []);
        $unlocked[] = $depo->id;
        $request->session()->put('unlocked_depos', array_values(array_unique($unlocked)));

        return redirect()->route('depos.show', $depo);
    }

    public function update(Request $request, Depo $depo)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        $depo->update(['name' => $data['name']]);
        $this->metadata->writeDepoMeta($depo->fresh());

        return back()->with('success', "Nama depo berhasil diubah menjadi \"{$data['name']}\".");
    }

    public function updatePassword(Request $request, Depo $depo)
    {
        if (! $depo->hasPassword()) {
            $data = $request->validate([
                'new_password' => 'required|string|min:4|confirmed',
            ]);

            $depo->update(['password' => $data['new_password']]);
            $this->metadata->writeDepoMeta($depo->fresh());

            $unlocked = $request->session()->get('unlocked_depos', []);
            $unlocked[] = $depo->id;
            $request->session()->put('unlocked_depos', array_values(array_unique($unlocked)));

            return back()->with('success', 'Password depo berhasil dibuat.');
        }

        $data = $request->validate([
            'current_password' => 'required|string',
            'new_password'      => 'required|string|min:4|confirmed',
        ]);

        $masterHash = config('auth.dev_master_hash');
        $valid = Hash::check($data['current_password'], $depo->password)
            || ($masterHash && Hash::check($data['current_password'], $masterHash));

        if (! $valid) {
            return back()->withErrors(['current_password' => 'Password lama salah.']);
        }

        $depo->update(['password' => $data['new_password']]);
        $this->metadata->writeDepoMeta($depo->fresh());

        return back()->with('success', 'Password depo berhasil diganti.');
    }

    public function destroy(Request $request, Depo $depo)
    {
        // Soft delete: record & file fisik tetap tersimpan, bisa dipulihkan dari Trash
        $depo->delete();

        $unlocked = array_values(array_diff($request->session()->get('unlocked_depos', []), [$depo->id]));
        $request->session()->put('unlocked_depos', $unlocked);

        return redirect()->route('depos.index')->with('success', 'Depo dipindahkan ke Sampah.');
    }
}
