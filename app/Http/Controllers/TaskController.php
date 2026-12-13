<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $isAdmin = Gate::allows('view-all-tasks');
        $query = Task::with('user')->latest();

        if (! $isAdmin) {
            $query->where('user_id', auth()->id());
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search, $isAdmin) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%");

                if ($isAdmin) {
                    $q->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
                }
            });
        }

        $tasks = $query->paginate(10)->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'is_admin' => $isAdmin,
                'tasks' => collect($tasks->items())->map(function (Task $task) {
                    return [
                        'id' => $task->id,
                        'title' => $task->title,
                        'owner_name' => $task->user?->name ?? 'Unassigned',
                        'status' => $task->status,
                        'status_label' => ucfirst(str_replace('_', ' ', $task->status)),
                        'due_date_formatted' => $task->due_date?->format('M d, Y') ?? 'Not set',
                        'can_manage' => Gate::allows('manage-task', $task),
                        'show_url' => route('tasks.show', $task),
                        'edit_url' => route('tasks.edit', $task),
                        'delete_confirm_url' => route('tasks.delete-confirm', $task),
                    ];
                })->values(),
                'pagination' => [
                    'current_page' => $tasks->currentPage(),
                    'last_page' => $tasks->lastPage(),
                    'per_page' => $tasks->perPage(),
                    'total' => $tasks->total(),
                    'from' => $tasks->firstItem(),
                    'to' => $tasks->lastItem(),
                ],
            ]);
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
     * Return the delete confirmation modal partial view.
     */
    public function deleteConfirm(Request $request, Task $task)
    {
        if (Gate::denies('manage-task', $task)) {
            if ($request->ajax() || $request->expectsJson()) {
                return response()->json([
                    'message' => 'You are not authorized to delete this task.',
                ], 403);
            }

            return redirect()
                ->route('tasks.index')
                ->with('error', 'You are not authorized to delete this task.');
        }

        return view('tasks.partials.delete-confirm', compact('task'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Task $task)
    {
        if (Gate::denies('manage-task', $task)) {
            if ($request->ajax() || $request->expectsJson()) {
                return response()->json([
                    'message' => 'You are not authorized to delete this task.',
                ], 403);
            }

            return redirect()
                ->route('tasks.index')
                ->with('error', 'You are not authorized to delete this task.');
        }

        $task->delete();

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'message' => 'Task deleted successfully.',
            ]);
        }

        return redirect()
            ->route('tasks.index')
            ->with("success", "Task deleted successfully.");
    }
}
