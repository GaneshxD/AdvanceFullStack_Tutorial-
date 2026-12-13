<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (Gate::allows('view-all-tasks')) {
            $tasks = Task::with('user')->latest()->get();
        } else {
            $tasks = Task::with('user')
                ->where('user_id', auth()->id())
                ->latest()
                ->get();
        }

        return view("tasks.index", compact('tasks'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view("tasks.create");
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTaskRequest $request)
    {
        $validated = $request->validated();
        $validated['user_id'] = auth()->id();

        Task::create($validated);

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Task created successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(Task $task)
    {
        if (Gate::denies('view-task', $task)) {
            return redirect()
                ->route('tasks.index')
                ->with('error', 'You are not authorized to view this task.');
        }

        return view('tasks.show', compact("task"));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Task $task)
    {
        if (Gate::denies('manage-task', $task)) {
            return redirect()
                ->route('tasks.index')
                ->with('error', 'You are not authorized to edit this task.');
        }

        return view('tasks.edit', compact('task'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTaskRequest $request, Task $task)
    {
        if (Gate::denies('manage-task', $task)) {
            return redirect()
                ->route('tasks.index')
                ->with('error', 'You are not authorized to update this task.');
        }

        $validated = $request->validated();

        $task->update($validated);

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Task updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Task $task)
    {
        if (Gate::denies('manage-task', $task)) {
            return redirect()
                ->route('tasks.index')
                ->with('error', 'You are not authorized to delete this task.');
        }

        $task->delete();

        return redirect()
            ->route('tasks.index')
            ->with("success", "Task deleted successfully.");
    }
}
