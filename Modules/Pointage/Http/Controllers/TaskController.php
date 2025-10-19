<?php

namespace Modules\Pointage\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Pointage\Entities\Task;
use Illuminate\Routing\Controller;


class TaskController extends Controller
{
    //* Get all tasks
    public function index () {
        $tasks = Task::all();

        return response()->json($tasks);
    }

    //* Create a new task
    public function store (Request $request) {

        $validatedData = $request->validate([
            'title' => 'required|string|max:40',
            'description' => 'nullable|string|max:255',
            'priority' => 'required|integer|min:1|max:5'
        ]);
        $task = Task::create($validatedData);
        

        return response()->json($task, 201);
    }

    public function show ($id) {
        $task = Task::find($id);
        return response()->json($task);
    }

    public function update(Request $request, $id) {
        $task = Task::findOrFail($id);
        $validatedData = $request->validate([
            'title' => 'sometime|string|max:40',
            'description' => 'sometime|string|max:255',
            'priority' => 'sometime|integer|min:1|max:5'
        ]);
        $task->update($validatedData);
        return response()->json($task);
    }

    public function destroy ($id) {
        $task = Task::find($id);
        $task->delete();
        return response()->json(null, 204);
    }
    
}
