@extends('layouts.app')

@section('title', 'Shared Documents — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Shared Documents</h1>
        <p class="tb-page-subtitle">Upload, preview, and share policies, handbooks, templates, and department reports.</p>
    </div>
</div>

<div class="tb-split-main">
    <div>
        <div class="tb-card" style="margin-bottom: 1rem;">
            <form method="GET" action="{{ route('documents.index') }}" style="display:flex; gap:0.75rem; flex-wrap:wrap; align-items:end;">
                <div style="flex:2; min-width:170px;">
                    <label for="q" class="tb-label">Search Documents</label>
                    <input id="q" name="q" type="search" value="{{ $search }}" class="tb-input" placeholder="Title or filename...">
                </div>
                <div style="flex:1; min-width:130px;">
                    <label for="category" class="tb-label">Category</label>
                    <select id="category" name="category" class="tb-select">
                        <option value="">All</option>
                        @foreach (['policy', 'handbook', 'template', 'report', 'other'] as $cat)
                            <option value="{{ $cat }}" @selected($selectedCategory === $cat)>{{ ucfirst($cat) }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="flex:1; min-width:140px;">
                    <label for="filter_department_id" class="tb-label">Department</label>
                    <select id="filter_department_id" name="department_id" class="tb-select">
                        <option value="">All Departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) $selectedDepartment === (string) $department->id)>
                                {{ $department->name }} ({{ $department->code }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="display:flex; gap:0.45rem;">
                    <button type="submit" class="tb-btn tb-btn-navy">Filter</button>
                    <a href="{{ route('documents.index') }}" class="tb-btn tb-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="tb-card tb-card-flush tb-table-wrap">
            <table class="tb-table">
                <thead>
                    <tr>
                        <th>Document</th>
                        <th>Department &amp; Access</th>
                        <th>Size</th>
                        <th>Downloads</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documents as $document)
                        @php
                            $ext = strtoupper((string) pathinfo($document->original_filename, PATHINFO_EXTENSION) ?: 'DOC');
                        @endphp
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:0.75rem;">
                                    <span class="tb-doc-icon" aria-hidden="true">{{ \Illuminate\Support\Str::limit($ext, 4, '') }}</span>
                                    <div>
                                        <strong>{{ $document->title }}</strong>
                                        <div class="tb-muted" style="font-size:0.79rem;">
                                            {{ $document->original_filename }} &middot; {{ ucfirst($document->category) }} &middot; {{ $document->uploader?->name ?? 'Staff' }}
                                        </div>
                                        @if ($document->description)
                                            <div class="tb-muted" style="font-size:0.79rem;">{{ $document->description }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="display:flex; flex-direction:column; gap:0.3rem; align-items:flex-start;">
                                    @if ($document->approval_status === 'pending')
                                        <span class="tb-badge tb-badge-amber">Pending Approval</span>
                                    @elseif ($document->approval_status === 'rejected')
                                        <span class="tb-badge tb-badge-red">Declined</span>
                                    @endif

                                    @if ($document->department)
                                        <span class="tb-badge tb-badge-indigo">{{ $document->department->code }}</span>
                                    @endif

                                    @if ($document->is_public_to_staff)
                                        <span class="tb-badge tb-badge-teal">All Staff</span>
                                    @elseif ($document->department)
                                        <span class="tb-badge tb-badge-amber">{{ $document->department->code }} Only</span>
                                    @else
                                        <span class="tb-badge tb-badge-red">Private (Owner/Admin)</span>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $document->formattedSize() }}</td>
                            <td><span class="tb-badge">{{ $document->download_count }}</span></td>
                            <td>
                                <div style="display:flex; gap:0.35rem; flex-wrap:wrap;">
                                    @if (auth()->user()->isAdmin() && $document->approval_status !== 'approved')
                                        <form method="POST" action="{{ route('admin.documents.approve', $document) }}">
                                            @csrf
                                            <button type="submit" class="tb-btn tb-btn-primary tb-btn-sm">Approve</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('documents.preview', $document) }}" target="_blank" rel="noopener" class="tb-btn tb-btn-secondary tb-btn-sm">Preview</a>
                                    <a href="{{ route('documents.download', $document) }}" class="tb-btn tb-btn-primary tb-btn-sm">Download</a>
                                    @if (auth()->user()->isAdmin() || auth()->id() === $document->user_id)
                                        <a href="{{ route('documents.edit', $document) }}" class="tb-btn tb-btn-secondary tb-btn-sm">Edit</a>
                                        <form method="POST" action="{{ route('documents.destroy', $document) }}" onsubmit="return confirm('Delete this document?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="tb-btn tb-btn-danger tb-btn-sm">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="tb-muted" style="text-align:center; padding:2rem;">No accessible documents found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($documents->hasPages())
            <div style="margin-top: 1rem;">
                {{ $documents->links() }}
            </div>
        @endif
    </div>

    <div id="upload-document" class="tb-card">
        <h2 style="margin-top:0; font-size:1.15rem; margin-bottom:0.25rem;">Upload Shared Document</h2>
        <p class="tb-muted" style="margin-top:0; margin-bottom:1.1rem; font-size:0.84rem;">
            Allowed: PDF, Office docs, TXT, CSV, PNG, JPG (max 10 MB).
        </p>

        <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" data-validate="true" novalidate>
            @csrf

            <div class="tb-form-group">
                <label for="doc-title" class="tb-label">Document Title</label>
                <input id="doc-title" name="title" type="text" value="{{ old('title') }}" class="tb-input" required data-minlength="2">
            </div>

            <div class="tb-grid tb-grid-2" style="grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap:0.8rem;">
                <div class="tb-form-group">
                    <label for="doc-category" class="tb-label">Category</label>
                    <select id="doc-category" name="category" class="tb-select" required>
                        @foreach (['policy', 'handbook', 'template', 'report', 'other'] as $cat)
                            <option value="{{ $cat }}" @selected(old('category', 'policy') === $cat)>{{ ucfirst($cat) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="tb-form-group">
                    <label for="doc-department" class="tb-label">Department</label>
                    <select id="doc-department" name="department_id" class="tb-select">
                        <option value="">General / All</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="tb-form-group">
                <label for="doc-access-scope" class="tb-label">Who Can View &amp; Download</label>
                <select id="doc-access-scope" name="access_scope" class="tb-select" required>
                    <option value="all_staff" @selected(old('access_scope', 'all_staff') === 'all_staff')>All Staff (Public within Intranet)</option>
                    <option value="department_only" @selected(old('access_scope') === 'department_only')>Department Only (Restricted to selected department)</option>
                    <option value="private" @selected(old('access_scope') === 'private')>Private (Uploader &amp; Admins only)</option>
                </select>
            </div>

            <div class="tb-form-group">
                <label for="doc-description" class="tb-label">Description (Optional)</label>
                <textarea id="doc-description" name="description" rows="2" class="tb-textarea">{{ old('description') }}</textarea>
            </div>

            <div class="tb-form-group">
                <label for="doc-file" class="tb-label">Select File</label>
                <div class="tb-file-drop">
                    <input id="doc-file" name="file" type="file" class="tb-input" required data-max-mb="10">
                    <div id="doc-file-preview" class="tb-muted" style="font-size:0.78rem; margin-top:0.45rem;">No file chosen yet (max 10 MB)</div>
                </div>
            </div>

            <button type="submit" class="tb-btn tb-btn-primary" style="width:100%;">Upload Document</button>
        </form>
    </div>
</div>
@endsection
