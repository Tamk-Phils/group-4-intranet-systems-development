<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnouncementResource;
use App\Http\Resources\DocumentResource;
use App\Http\Resources\EmployeeResource;
use App\Models\Announcement;
use App\Models\Document;
use App\Models\User;
use App\Services\SupabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeamBoardApiController extends Controller
{
    /**
     * Return paginated active employees for enterprise integration.
     */
    public function employees(): AnonymousResourceCollection
    {
        $employees = User::query()
            ->with('department')
            ->active()
            ->orderBy('name')
            ->paginate(20);

        return EmployeeResource::collection($employees);
    }

    /**
     * Return published announcements visible to the authenticated user.
     */
    public function announcements(Request $request): AnonymousResourceCollection
    {
        $announcements = Announcement::query()
            ->visibleTo($request->user())
            ->with(['author:id,name', 'department:id,name,code'])
            ->approved()
            ->active()
            ->pinnedFirst()
            ->paginate(20);

        return AnnouncementResource::collection($announcements);
    }

    /**
     * Return shared document metadata list visible to the authenticated user.
     */
    public function documents(Request $request): AnonymousResourceCollection
    {
        $documents = Document::query()
            ->visibleTo($request->user())
            ->with(['uploader:id,name', 'department:id,name,code'])
            ->where('approval_status', 'approved')
            ->latest()
            ->paginate(20);

        return DocumentResource::collection($documents);
    }

    /**
     * Return Supabase connectivity and database driver status.
     */
    public function supabaseStatus(SupabaseService $supabase): JsonResponse
    {
        return response()->json([
            'metadata' => $supabase->metadata(),
            'status' => $supabase->checkStatus(),
        ]);
    }
}
