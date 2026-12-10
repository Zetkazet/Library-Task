@extends('layouts.app')

@section('title', 'Authors — Catalog')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Authors</h1>
    <button class="btn btn-primary" id="btn-add">+ Add Author</button>
</div>

<div class="card mb-3">
    <div class="card-body pb-2">
        <form id="filter-form" class="row g-2 align-items-end" onsubmit="return false">
            <div class="col-md-4">
                <label class="form-label small mb-1" for="f-q">Search name or email</label>
                <input class="form-control form-control-sm" id="f-q" placeholder="e.g. andira">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1" for="f-sort">Sort by</label>
                <select class="form-select form-select-sm" id="f-sort">
                    <option value="name">Name</option>
                    <option value="birth_date">Birth date</option>
                    <option value="created_at">Recently added</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="f-dir">Order</label>
                <select class="form-select form-select-sm" id="f-dir">
                    <option value="asc">Asc</option>
                    <option value="desc">Desc</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="f-perpage">Per page</label>
                <select class="form-select form-select-sm" id="f-perpage">
                    <option value="5">5</option>
                    <option value="10" selected>10</option>
                    <option value="20">20</option>
                    <option value="50">50</option>
                </select>
            </div>
            <div class="col-12 mb-2">
                <button class="btn btn-sm btn-outline-primary" id="f-apply">Apply</button>
                <button class="btn btn-sm btn-outline-secondary" id="f-reset">Reset</button>
            </div>
        </form>
    </div>
</div>

<div id="list-alert" class="alert d-none" role="alert"></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Birth date</th>
                    <th class="text-end">Books</th>
                    <th class="text-end" style="width: 120px">Actions</th>
                </tr>
            </thead>
            <tbody id="rows">
                <tr><td colspan="6" class="text-center text-muted py-4">Loading…</td></tr>
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center gap-2">
        <span id="page-info" class="text-muted small"></span>
        <nav id="pager" aria-label="Authors pagination"></nav>
    </div>
</div>

{{-- Create / edit modal --}}
<div class="modal fade" id="author-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="author-modal-title">Add Author</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="author-form" novalidate>
                <div class="modal-body">
                    <div id="author-form-alert" class="alert d-none" role="alert"></div>
                    <div class="mb-3">
                        <label class="form-label" for="a-name">Name *</label>
                        <input class="form-control" id="a-name" name="name" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="a-email">Email *</label>
                        <input type="email" class="form-control" id="a-email" name="email" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="a-birth">Birth date</label>
                        <input type="date" class="form-control" id="a-birth" name="birth_date">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-1">
                        <label class="form-label" for="a-bio">Bio</label>
                        <textarea class="form-control" id="a-bio" name="bio" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="author-save">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="/js/authors.js"></script>
@endsection
