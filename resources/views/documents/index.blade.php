@extends('layouts.app')

@section('title', 'Shared Documents — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Shared Documents</h1>
        <p class="tb-muted" style="margin:0.25rem 0 0;">Secure internal policies, handbooks, templates, and reports.</p>
    </div>
</div>

<div class="tb-grid tb-grid-2" style="align-items:start;">
    <div>
        <div class="tb-card" style="margin-bottom: 1rem;">
            <form method="GET" action="{{ route('documents.index') }}" style="display:flex; gap:0.65rem; flex-wrap:wrap; align-items:end;">
                <div style="flex:2; min-width:170px;">
                    <label for="q" class="tb-label">Search</label>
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
                <button type="submit" class="tb-btn tb-btn-primary">Filter</button>
            </form>
        </div>

        <div class="tb-card tb-table-wrap">
            <table class="tb-table">
                <thead>
                    <tr>
                        <th>Document</th>
                        <th>Category</th>
                        <th>Size</th>
                        <th>Downloads</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documents as $document)
                        <tr>
                            <td>
                                <strong>{{ $document->title }}</strong>
                                <div class="tb-muted" style="font-size:0.82rem;">
                                    {{ $document->original_filename }} &middot; Uploaded by {{ $document->uploader?->name ?? 'Staff' }}
                                </div>
                                @if ($document->description)
                                    <div class="tb-muted" style="font-size:0.82rem;">{{ $document->description }}</div>
                                @endif
                            </td>
                            <td><span class="tb-badge tb-badge-blue">{{ ucfirst($document->category) }}</span></td>
                            <td>{{ $document->formattedSize() }}</td>
                            <td>{{ $document->download_count }}</td>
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
                        <tr><td colspan="5" class="tb-muted">No documents uploaded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div style="margin-top: 1rem;">
                {{ $documents->links() }}
            </div>
        </div>
    </div>

    <div id="upload-document" class="tb-card">
        <h2 style="margin-top:0; font-size:1.15rem;">Upload Shared Document</h2>
        <p class="tb-muted" style="margin-top:0; font-size:0.86rem;">
            Allowed formats: PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, TXT, CSV, PNG, JPG (max 10 MB).
        </p>

        <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" data-validate="true" novalidate>
            @csrf

            <div class="tb-form-group">
                <label for="doc-title" class="tb-label">Document Title</label>
                <input id="doc-title" name="title" type="text" value="{{ old('title') }}" class="tb-input" required data-minlength="2">
            </div>

            <div class="tb-grid tb-grid-2">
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
                <textarea id="doc-description" name="description" rows="3" class="tb-textarea">{{ old('description') }}</textarea>
            </div>

            <div class="tb-form-group">
                <label for="doc-file" class="tb-label">Select File</label>
                <input id="doc-file" name="file" type="file" class="tb-input" required data-max-mb="10">
            </div>

            <button type="submit" class="tb-btn tb-btn-primary" style="width:100%;">Upload Document</button>
        </form>
    </div>
</div>
@endsection
