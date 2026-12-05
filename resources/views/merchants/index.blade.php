@extends('layouts.app')

@section('title', 'Merchant Directory - Reconciler')

@section('content')
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Thêm Merchant mới</div>
                <div class="card-body">
                    <form action="{{ route('merchants.store') }}" method="POST">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Từ khóa nhận diện (Merchant Name) *</label>
                            <input
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                class="form-control form-control-sm"
                                placeholder="VD: HOME DEPOT, SHELL OIL..."
                                required
                            >
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Suggested Category</label>
                            <input
                                type="text"
                                name="suggested_category"
                                value="{{ old('suggested_category') }}"
                                list="cat-options"
                                class="form-control form-control-sm"
                                placeholder="Chọn hoặc nhập Category..."
                            >
                            <datalist id="cat-options">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Ghi chú</label>
                            <textarea
                                name="description"
                                rows="2"
                                class="form-control form-control-sm"
                            >{{ old('description') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Lưu Merchant</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Danh bạ Merchant ({{ $merchants->count() }})</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Từ khóa Merchant</th>
                                <th>Suggested Category</th>
                                <th>Ghi chú</th>
                                <th class="text-end" style="width: 110px;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($merchants as $m)
                                <tr>
                                    <td class="fw-semibold">{{ $m->name }}</td>
                                    <td>
                                        <form
                                            action="{{ route('merchants.update', $m) }}"
                                            method="POST"
                                            class="d-flex gap-1"
                                        >
                                            @csrf
                                            @method('PUT')
                                            <input
                                                type="text"
                                                name="suggested_category"
                                                list="cat-options"
                                                value="{{ $m->suggested_category }}"
                                                class="form-control form-control-sm"
                                            >
                                            <input
                                                type="hidden"
                                                name="description"
                                                value="{{ $m->description }}"
                                            >
                                            <button
                                                type="submit"
                                                class="btn btn-outline-primary btn-sm"
                                                title="Cập nhật"
                                            >
                                                <i class="bi bi-save"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="text-muted small">{{ $m->description }}</td>
                                    <td class="text-end">
                                        <form
                                            action="{{ route('merchants.destroy', $m) }}"
                                            method="POST"
                                            onsubmit="return confirm('Xóa merchant này?')"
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
                                    <td colspan="4" class="text-center text-muted py-4">Chưa có dữ liệu Merchant
                                        Directory.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
