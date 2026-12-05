@extends('layouts.app')

@section('title', 'Categories - Reconciler')

@section('content')
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Thêm Category mới</div>
                <div class="card-body">
                    <form action="{{ route('categories.store') }}" method="POST">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Tên Category (khớp QuickBooks) *</label>
                            <input
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                class="form-control form-control-sm"
                                placeholder="VD: Office Supplies, Meals..."
                                required
                            >
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Mô tả</label>
                            <textarea
                                name="description"
                                rows="2"
                                class="form-control form-control-sm"
                            >{{ old('description') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Thêm Category</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Danh sách Categories ({{ $categories->count() }})</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tên Category</th>
                                <th>Mô tả</th>
                                <th class="text-end" style="width: 110px;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categories as $cat)
                                <tr>
                                    <td class="fw-semibold">{{ $cat->name }}</td>
                                    <td class="text-muted small">{{ $cat->description }}</td>
                                    <td class="text-end">
                                        <form
                                            action="{{ route('categories.destroy', $cat) }}"
                                            method="POST"
                                            onsubmit="return confirm('Xóa category này?')"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">Chưa có Category nào.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
