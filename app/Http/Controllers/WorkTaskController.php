<?php

namespace App\Http\Controllers;

use App\Models\WorkTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WorkTaskController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'estimated_hours' => ['required', 'numeric', 'decimal:0,1', 'between:0.1,999.9'],
            'priority' => ['required', 'in:low,medium,high'],
            'deadline_date' => ['nullable', 'date'],
            'deadline_time' => ['nullable', 'date_format:H:i'],
        ]);

        $task = $request->user()->workTasks()->create($validated);

        return back()->with('status', 'Tugas kerja berhasil ditambahkan.')
            ->with('offer_workload_analysis', $task->id);
    }

    public function toggle(Request $request, WorkTask $workTask): RedirectResponse
    {
        $task = $request->user()->workTasks()->findOrFail($workTask->id);

        if ($task->status === 'scheduled') {
            throw ValidationException::withMessages([
                'task' => 'Tugas terjadwal tidak dapat diubah menjadi selesai dari daftar ini.',
            ]);
        }

        $task->update([
            'status' => $task->status === 'pending' ? 'completed' : 'pending',
        ]);

        return back()->with('status', 'Status tugas berhasil diperbarui.');
    }

    public function destroy(Request $request, WorkTask $workTask): RedirectResponse
    {
        $request->user()->workTasks()->findOrFail($workTask->id)->delete();

        return back()->with('status', 'Tugas kerja berhasil dihapus.');
    }
}
