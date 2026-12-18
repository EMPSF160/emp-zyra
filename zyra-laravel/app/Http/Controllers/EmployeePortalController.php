<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EmployeePortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $portalUser = $request->attributes->get('portal_user');
        $employee = Employee::where('employee_id', $portalUser->employee_id)->firstOrFail();

        $docs = EmployeeDocument::where('employee_id', $employee->employee_id)
            ->orderByDesc('id')
            ->get()
            ->groupBy('doc_type');

        $profilePic = $docs->get('profile_photo')?->first();

        return view('employee.dashboard', [
            'employee' => $employee,
            'docsByType' => $docs,
            'profilePic' => $profilePic,
        ]);
    }

    public function downloadDocument(Request $request, int $id): BinaryFileResponse
    {
        $portalUser = $request->attributes->get('portal_user');
        $doc = EmployeeDocument::findOrFail($id);

        if ($portalUser->isEmployee() && $portalUser->employee_id !== $doc->employee_id) {
            abort(403, 'Forbidden.');
        }

        if ($portalUser->isHr()) {
            $owns = Employee::where('employee_id', $doc->employee_id)
                ->where('created_by_user_id', $portalUser->id)
                ->exists();
            if (!$owns) {
                abort(403, 'Forbidden.');
            }
        }

        $storagePath = storage_path('app/' . ltrim($doc->file_path, '/\\'));
        $legacyPath = base_path('../uploads/' . ltrim($doc->file_path, '/\\'));

        $path = file_exists($storagePath) ? $storagePath : (file_exists($legacyPath) ? $legacyPath : null);
        if (!$path) {
            abort(404, 'Document file not found on disk.');
        }

        return response()->file($path);
    }
}
