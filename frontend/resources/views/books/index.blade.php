@extends('layouts.app')

@section('title', 'Books — Catalog')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Books</h1>
    <button class="btn btn-primary" id="btn-add">+ Add Book</button>
</div>

{{-- Filters --}}
<div class="card mb-3">
    <div class="card-body pb-2">
        <form id="filter-form" class="row g-2 align-items-end" onsubmit="return false">
            <div class="col-md-3">
                <label class="form-label small mb-1" for="f-q">Search title</label>
                <input class="form-control form-control-sm" id="f-q" placeholder="e.g. rumah">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="f-author">Author</label>
                <select class="form-select form-select-sm" id="f-author">
                    <option value="">All authors</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="f-publisher">Publisher</label>
                <select class="form-select form-select-sm" id="f-publisher">
                    <option value="">All publishers</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="f-sort">Sort by</label>
                <select class="form-select form-select-sm" id="f-sort">
                    <option value="title">Title</option>
                    <option value="published_year">Published year</option>
                    <option value="price">Price</option>
                    <option value="created_at">Recently added</option>
                </select>
            </div>
            <div class="col-md-1">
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
                    <th>Title</th>
                    <th>ISBN</th>
                    <th>Author</th>
                    <th>Publisher</th>
                    <th>Year</th>
                    <th class="text-end">Price</th>
                    <th class="text-end" style="width: 120px">Actions</th>
                </tr>
            </thead>
            <tbody id="rows">
                <tr><td colspan="8" class="text-center text-muted py-4">Loading…</td></tr>
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center gap-2">
        <span id="page-info" class="text-muted small"></span>
        <nav id="pager" aria-label="Books pagination"></nav>
    </div>
</div>

{{-- Create / edit modal --}}
<div class="modal fade" id="book-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="book-modal-title">Add Book</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="book-form" novalidate>
                <div class="modal-body">
                    <div id="book-form-alert" class="alert d-none" role="alert"></div>
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label" for="b-title">Title *</label>
                            <input class="form-control" id="b-title" name="title" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="b-isbn">ISBN *</label>
                            <input class="form-control" id="b-isbn" name="isbn" required>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="b-year">Published year</label>
                            <input type="number" class="form-control" id="b-year" name="published_year" min="1000" max="2100">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="b-price">Price</label>
                            <input type="number" class="form-control" id="b-price" name="price" step="0.01" min="0">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="b-author">Author *</label>
                            <select class="form-select" id="b-author" name="author_id" required>
                                <option value="">— select —</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="b-publisher">Publisher *</label>
                        <select class="form-select" id="b-publisher" name="publisher_id" required>
                            <option value="">— select —</option>
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-1">
                        <label class="form-label" for="b-synopsis">Synopsis</label>
                        <textarea class="form-control" id="b-synopsis" name="synopsis" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="book-save">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="/js/books.js"></script>
@endsection
