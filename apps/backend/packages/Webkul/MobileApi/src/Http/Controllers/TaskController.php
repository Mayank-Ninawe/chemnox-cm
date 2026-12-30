<?php

namespace Webkul\MobileApi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Webkul\TaskManagement\Repositories\TaskRepository;

class TaskController extends Controller
{
    use ImageHelper;

    protected $taskRepository;

    public function __construct(TaskRepository $taskRepository)
    {
        $this->taskRepository = $taskRepository;
    }

    public function index(): JsonResponse
    {
        $user = Auth::user();

        $tasks = $this->taskRepository
            ->with(['assignedBy'])
            ->where('assigned_to', $user->id)
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($task) {
                return [
                    'id' => $task->id,
                    'title' => $task->title,
                    'description' => $task->description,
                    'category' => $task->category,
                    'priority' => $task->priority,
                    'status' => $task->status,
                    'deadline' => $task->deadline,
                    'assigned_by' => $task->assignedBy?->name,
                    'assigned_to' => $task->assigned_to,
                    'latitude' => $task->latitude,
                    'longitude' => $task->longitude,
                    'proof_image' => $task->proof_image,
                    'proof_notes' => $task->proof_notes,
                    'proof_submitted_at' => $task->proof_submitted_at,
                    'created_at' => $task->created_at,
                ];
            });

        return response()->json(['tasks' => $tasks]);
    }

    public function createTask(Request $request): JsonResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'category' => 'sometimes|in:general,shop_visit,order_collection,payment_followup,demo_activity',
            'priority' => 'sometimes|in:low,medium,high',
            'deadline' => 'nullable|date',
        ]);

        $task = $this->taskRepository->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'assigned_to' => $user->id,
            'assigned_by' => $user->id,
            'category' => $data['category'] ?? 'general',
            'priority' => $data['priority'] ?? 'medium',
            'status' => 'pending',
            'deadline' => $data['deadline'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'id' => $task->id,
        ], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $user = Auth::user();

        $task = $this->taskRepository->findOrFail($id);

        if ($task->assigned_to !== $user->id) {
            return response()->json(['message' => 'Task not found'], 404);
        }

        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'category' => 'sometimes|in:general,shop_visit,order_collection,payment_followup,demo_activity',
            'priority' => 'sometimes|in:low,medium,high',
            'deadline' => 'nullable|date',
        ]);

        $task->update($data);

        return response()->json([
            'success' => true,
            'id' => $task->id,
        ]);
    }

    public function productDemos(): JsonResponse
    {
        $user = Auth::user();

        $demos = $this->taskRepository
            ->where('assigned_to', $user->id)
            ->where('category', 'demo_activity')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($task) {
                $details = [];

                if ($task->description) {
                    $decoded = json_decode($task->description, true);
                    $details = is_array($decoded) ? $decoded : [];
                }

                return [
                    'id' => $task->id,
                    'title' => $task->title,
                    'description' => $task->description,
                    'product_id' => $details['product_id'] ?? null,
                    'shop_id' => $details['shop_id'] ?? null,
                    'farmer_name' => $details['farmer_name'] ?? null,
                    'demo_date' => $details['demo_date'] ?? $task->deadline,
                    'notes' => $details['notes'] ?? null,
                    'outcome' => $details['outcome'] ?? null,
                    'proof_image' => $task->proof_image,
                    'status' => $task->status,
                    'created_at' => $task->created_at,
                ];
            });

        return response()->json(['demos' => $demos]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            'product_id' => 'nullable|exists:products,id',
            'shop_id' => 'nullable|exists:shops,id',
            'farmer_name' => 'required|string|max:255',
            'demo_date' => 'required|date',
            'notes' => 'nullable|string|max:5000',
            'outcome' => 'nullable|in:successful,unsuccessful,partial',
            'proof_image' => 'nullable|string',
        ]);

        $title = 'Product Demo - '.$data['farmer_name'];
        $description = json_encode([
            'product_id' => $data['product_id'] ?? null,
            'shop_id' => $data['shop_id'] ?? null,
            'farmer_name' => $data['farmer_name'],
            'demo_date' => $data['demo_date'],
            'notes' => $data['notes'] ?? null,
            'outcome' => $data['outcome'] ?? null,
        ]);

        $taskData = [
            'title' => $title,
            'description' => $description,
            'assigned_to' => $user->id,
            'assigned_by' => $user->id,
            'category' => 'demo_activity',
            'priority' => 'medium',
            'status' => 'pending',
            'deadline' => $data['demo_date'],
        ];

        if (! empty($data['proof_image'])) {
            $stored = $this->storeImage($data['proof_image'], 'proofs');
            if (empty($stored)) {
                return response()->json(['message' => 'Invalid proof image format. Accepted: base64 data URL for png, jpeg, jpg, webp'], 422);
            }
            $taskData['proof_image'] = $stored;
        }

        $task = $this->taskRepository->create($taskData);

        return response()->json([
            'success' => true,
            'id' => $task->id,
        ], 201);
    }

    public function updateStatus(Request $request, $id): JsonResponse
    {
        $user = Auth::user();

        $task = $this->taskRepository->findOrFail($id);

        if ($task->assigned_to !== $user->id) {
            return response()->json(['message' => 'Task not found'], 404);
        }

        $request->validate([
            'status' => 'required|in:pending,in_progress,completed',
            'proof_image' => 'nullable|string',
            'proof_notes' => 'nullable|string|max:2000',
        ]);

        $data = ['status' => $request->status];

        if ($request->status == 'in_progress') {
            $data['started_at'] = now();
        }
        if ($request->status == 'completed') {
            $data['completed_at'] = now();
        }
        if ($request->has('latitude')) {
            $data['latitude'] = $request->latitude;
        }
        if ($request->has('longitude')) {
            $data['longitude'] = $request->longitude;
        }
        if ($request->has('proof_image')) {
            $stored = $this->storeImage($request->proof_image, 'proofs');
            if (empty($stored)) {
                return response()->json(['message' => 'Invalid proof image format. Accepted: base64 data URL for png, jpeg, jpg, webp'], 422);
            }
            $data['proof_image'] = $stored;
        }
        if ($request->has('proof_notes')) {
            $data['proof_notes'] = $request->proof_notes;
        }

        if ($request->filled('proof_image') || $request->filled('proof_notes')) {
            $data['proof_submitted_at'] = now();
        }

        $task->update($data);

        return response()->json(['success' => true, 'status' => $task->status]);
    }
}
