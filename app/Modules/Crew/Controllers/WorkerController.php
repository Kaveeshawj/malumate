<?php

namespace App\Modules\Crew\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\WorkerLoginService;
use App\Modules\Crew\Models\DocumentFile;
use App\Modules\Crew\Models\Worker;
use App\Modules\Crew\Models\WorkerDocument;
use App\Support\Logging\BusinessLog;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WorkerController extends Controller
{
    public function index(Request $request)
    {
        $workers = Worker::query()
            ->where('owner_id', $request->user()->owner_id)
            ->latest()
            ->paginate(20);

        return view('owner.crew.index', compact('workers'));
    }

    public function create()
    {
        return view('owner.crew.form', ['worker' => new Worker]);
    }

    public function store(Request $request, WorkerLoginService $loginService)
    {
        $data = $this->validatedData($request);
        $data['owner_id'] = $request->user()->owner_id;
        $data['is_active'] = $request->boolean('is_active');

        $worker = null;
        DB::transaction(function () use ($request, $data, $loginService, &$worker) {
            $worker = Worker::query()->create($data);
            $loginService->createWorkerLogin($worker);
            $this->storeDocument($request, $worker, 'nic_front', 'NIC_FRONT');
            $this->storeDocument($request, $worker, 'nic_back', 'NIC_BACK');
        });
        BusinessLog::info('worker.created', 'Worker created successfully', ['worker_id' => $worker->id]);

        return redirect()->route('owner.crew.index')->with('success', __('Worker added successfully.'));
    }

    public function show(Request $request, Worker $worker)
    {
        $this->authorizeOwner($request, $worker);
        $worker->load(['documents.file']);

        return view('owner.crew.show', compact('worker'));
    }

    public function edit(Request $request, Worker $worker)
    {
        $this->authorizeOwner($request, $worker);
        $worker->load('documents.file');

        return view('owner.crew.form', compact('worker'));
    }

    public function update(Request $request, Worker $worker, WorkerLoginService $loginService)
    {
        $this->authorizeOwner($request, $worker);
        $data = $this->validatedData($request);
        $data['is_active'] = $request->boolean('is_active');

        $oldNic = (string) $worker->nic_no;

        DB::transaction(function () use ($request, $worker, $data, $loginService, $oldNic) {
            $worker->update($data);

            if (! $worker->is_active) {
                $loginService->deactivateWorkerLogin($worker);
            } elseif ($oldNic !== (string) $worker->nic_no) {
                $loginService->updateWorkerLoginPin($worker, true);
            } elseif ($worker->phone !== null) {
                $loginService->updateWorkerLoginPin($worker, false);
            }
            $this->replaceDocument($request, $worker, 'nic_front', 'NIC_FRONT');
            $this->replaceDocument($request, $worker, 'nic_back', 'NIC_BACK');
        });
        BusinessLog::info('worker.updated', 'Worker updated successfully', ['worker_id' => $worker->id]);

        return redirect()->route('owner.crew.show', $worker)->with('success', __('Worker updated successfully.'));
    }

    private function validatedData(Request $request): array
    {
        $ownerId = $request->user()->owner_id;

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'nickname' => ['nullable', 'string', 'max:80'],
            'nic_no' => ['required', 'string', 'regex:/^(?:[0-9]{9}[VvXx]|[0-9]{12})$/', 'max:20', Rule::unique('workers', 'nic_no')->where(fn ($query) => $query->where('owner_id', $ownerId))->ignore($request->route('worker'))],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
            'default_role' => ['required', 'in:CAPTAIN,CREW'],
            'joined_on' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
            'nic_front' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'nic_back' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $data['phone'] = PhoneNumber::normalizePhoneNumber($data['phone']);

        $worker = $request->route('worker');
        $loginQuery = User::query()->where('phone', $data['phone']);

        if ($worker) {
            $existingUserId = User::query()->where('worker_id', $worker->id)->value('id');
            if ($existingUserId) {
                $loginQuery->where('id', '!=', $existingUserId);
            }
        }

        $existingLogin = $loginQuery->exists();

        if ($existingLogin) {
            throw ValidationException::withMessages([
                'phone' => 'Phone number is already used by another login. / දුරකථන අංකය වෙනත් පිවිසුමක් සඳහා භාවිතා වේ.',
            ]);
        }

        return $data;
    }

    public function resetLogin(Request $request, Worker $worker, WorkerLoginService $loginService)
    {
        $this->authorizeOwner($request, $worker);

        try {
            $loginService->updateWorkerLoginPin($worker, true);
        } catch (\InvalidArgumentException) {
            return back()->withErrors(['nic_no' => 'Invalid NIC. / වලංගු නොවන හැඳුනුම්පත් අංකය.']);
        }

        BusinessLog::info('worker.login_reset', 'Worker login re-synchronized successfully', ['worker_id' => $worker->id]);

        return back()->with('success', __('Worker login re-synchronized successfully.'));
    }

    private function storeDocument(Request $request, Worker $worker, string $field, string $docType): void
    {
        if (! $request->hasFile($field)) {
            return;
        }

        $uploaded = $request->file($field);
        $storedPath = $uploaded->store('documents', 'local');
        $contents = Storage::disk('local')->get($storedPath);

        $file = DocumentFile::query()->create([
            'owner_id' => $worker->owner_id,
            'stored_path' => $storedPath,
            'original_name' => $uploaded->getClientOriginalName(),
            'mime_type' => $uploaded->getClientMimeType(),
            'size_bytes' => $uploaded->getSize(),
            'sha256' => hash('sha256', $contents),
            'uploaded_by' => $request->user()->id,
            'created_at' => now(),
        ]);

        $document = WorkerDocument::query()->create([
            'worker_id' => $worker->id,
            'file_id' => $file->id,
            'doc_type' => $docType,
            'created_at' => now(),
        ]);
        BusinessLog::info('document.uploaded', 'Document uploaded successfully', ['document_id' => $document->id, 'worker_id' => $worker->id]);
    }

    private function replaceDocument(Request $request, Worker $worker, string $field, string $docType): void
    {
        if (! $request->hasFile($field)) {
            return;
        }

        $existing = WorkerDocument::query()
            ->where('worker_id', $worker->id)
            ->where('doc_type', $docType)
            ->with('file')
            ->first();

        if ($existing) {
            $file = $existing->file;
            $existing->delete();

            if ($file) {
                Storage::disk('local')->delete($file->stored_path);
                $file->delete();
            }
        }

        $this->storeDocument($request, $worker, $field, $docType);
    }

    private function authorizeOwner(Request $request, Worker $worker): void
    {
        abort_unless($worker->owner_id === $request->user()->owner_id, 404);
    }
}
