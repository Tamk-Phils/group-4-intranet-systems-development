@extends('layouts.app')

@section('title', 'Shared Documents — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Shared Documents</h1>
        <p class="tb-page-subtitle">Department-scoped policies, handbooks, templates, and official reports.</p>
    </div>
</div>

<div class="tb-split-main">
    <div>
        <div class="tb-card" style="margin-bottom: 1rem;">
            <form method="GET" action="{{ route('documents.index') }}" style="display:flex; gap:0.75rem; flex-wrap:wrap; align-items:end;">
                <div style="flex:2; min-width:180px;">
                    <label for="q" class="tb-label">Search Documents</label>
                    <input id="q" name="q" type="search" value="{{ $search }}" class="tb-input" placeholder="Title or filename...">
                </div>
                <div style="flex:1; min-width:140px;">
                    <label for="category" class="tb-label">Category</label>
                    <select id="category" name="category" class="tb-select">
                        <option value="">All</option>
                        @foreach (['policy', 'handbook', 'template', 'report', 'other'] as $cat)
                            <option value="{{ $cat }}" @selected($selectedCategory === $cat)>{{ ucfirst($cat) }}</option>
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
                        <th>Access Scope</th>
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
                                @if (! $document->is_public_to_staff)
                                    <span class="tb-badge tb-badge-red">Private (Owner/Admin)</span>
                                @elseif ($document->department)
                                    <span class="tb-badge tb-badge-indigo">{{ $document->department->code }} Only</span>
                                @else
                                    <span class="tb-badge tb-badge-teal">All Staff</span>
                                @endif
                            </td>
                            <td>{{ $document->formattedSize() }}</td>
                            <td><span class="tb-badge">{{ $document->download_count }}</span></td>
                            <td>
                                <div style="display:flex; gap:0.4rem;">
                                    <a href="{{ route('documents.download', $document) }}" class="tb-btn tb-btn-secondary tb-btn-sm">Download</a>
                                    @if (auth()->user()->isAdmin() || auth()->id() === $document->user_id)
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
                    <label for="doc-department" class="tb-label">Department Scope</label>
                    <select id="doc-department" name="department_id" class="tb-select">
                        <option value="">All Staff</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="tb-form-group">
                <label for="doc-description" class="tb-label">Description (Optional)</label>
                <textarea id="doc-description" name="description" rows="2" class="tb-textarea">{{ old('description') }}</textarea>
            </div>

            <div class="tb-form-group">
                <label style="display:inline-flex; align-items:center; gap:0.45rem; font-size:0.86rem;">
                    <input type="hidden" name="is_public_to_staff" value="0">
                    <input type="checkbox" name="is_public_to_staff" value="1" @checked(old('is_public_to_staff', true))>
                    Visible to staff in selected scope
                </label>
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
