@extends('layouts.app')

@section('title', 'Bàn đối soát - Reconciler')

@section('content')
    <div x-data="reconcileApp()">
        <!-- Thống kê nhanh -->
        <div class="row g-2 mb-3">
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Dữ liệu QuickBooks</div>
                            <div class="fs-5 fw-bold text-primary">{{ number_format($stats['qb_count']) }}</div>
                        </div>
                        <i class="bi bi-journal-check fs-3 text-primary opacity-25"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Đã loại trừ (Trùng QB)</div>
                            <div class="fs-5 fw-bold text-secondary">{{ number_format($stats['excluded_count']) }}</div>
                        </div>
                        <i class="bi bi-eye-slash fs-3 text-secondary opacity-25"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Cần xử lý (Pending)</div>
                            <div class="fs-5 fw-bold text-warning">{{ number_format($stats['pending_count']) }}</div>
                        </div>
                        <i class="bi bi-hourglass-split fs-3 text-warning opacity-25"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Sẵn sàng xuất (Approved)</div>
                            <div class="fs-5 fw-bold text-success">{{ number_format($stats['approved_count']) }}</div>
                        </div>
                        <i class="bi bi-check2-circle fs-3 text-success opacity-25"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Khu vực Import & Lọc ngày -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body py-2 px-3">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-6">
                        <form
                            action="{{ route('reconcile.import') }}"
                            method="POST"
                            enctype="multipart/form-data"
                            class="row g-2 align-items-end"
                        >
                            @csrf
                            <div class="col-sm-4">
                                <label class="form-label small fw-semibold mb-1">Nguồn file CSV</label>
                                <select
                                    name="upload_target"
                                    class="form-select form-select-sm"
                                    required
                                >
                                    <option value="qb">1. QuickBooks (Đối chiếu)</option>
                                    <option value="checking">2. PNC Checking</option>
                                    <option value="credit">3. PNC Credit Card</option>
                                </select>
                            </div>
                            <div class="col-sm-5">
                                <label class="form-label small fw-semibold mb-1">Chọn file CSV</label>
                                <input
                                    type="file"
                                    name="csv_file"
                                    accept=".csv,.txt"
                                    class="form-control form-control-sm"
                                    required
                                >
                            </div>
                            <div class="col-sm-3">
                                <button type="submit" class="btn btn-primary btn-sm w-100">
                                    <i class="bi bi-upload me-1"></i> Import
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="col-lg-4">
                        <form
                            action="{{ route('dashboard') }}"
                            method="GET"
                            class="row g-2 align-items-end"
                        >
                            <div class="col-4">
                                <label class="form-label small fw-semibold mb-1">Từ ngày</label>
                                <input
                                    type="date"
                                    name="from_date"
                                    value="{{ $from }}"
                                    class="form-control form-control-sm"
                                >
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold mb-1">Đến ngày</label>
                                <input
                                    type="date"
                                    name="to_date"
                                    value="{{ $to }}"
                                    class="form-control form-control-sm"
                                >
                            </div>
                            <div class="col-4 d-flex gap-1">
                                <button type="submit" class="btn btn-outline-secondary btn-sm w-100">Lọc</button>
                                @if ($from || $to)
                                    <a
                                        href="{{ route('dashboard') }}"
                                        class="btn btn-outline-danger btn-sm"
                                        title="Xóa lọc"
                                    >
                                        <i class="bi bi-x"></i>
                                    </a>
                                @endif
                            </div>
                        </form>
                    </div>

                    <div class="col-lg-2 text-lg-end">
                        <div class="dropdown">
                            <button
                                class="btn btn-outline-danger btn-sm dropdown-toggle w-100"
                                type="button"
                                data-bs-toggle="dropdown"
                            >
                                <i class="bi bi-trash me-1"></i> Dọn dữ liệu
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <form
                                        action="{{ route('workspace.clear') }}"
                                        method="POST"
                                        onsubmit="return confirm('Xóa toàn bộ dữ liệu QuickBooks?')"
                                    >
                                        @csrf
                                        <input
                                            type="hidden"
                                            name="target"
                                            value="qb"
                                        >
                                        <button class="dropdown-item" type="submit">Xóa bảng QuickBooks</button>
                                    </form>
                                </li>
                                <li>
                                    <form
                                        action="{{ route('workspace.clear') }}"
                                        method="POST"
                                        onsubmit="return confirm('Xóa toàn bộ dữ liệu PNC?')"
                                    >
                                        @csrf
                                        <input
                                            type="hidden"
                                            name="target"
                                            value="bank"
                                        >
                                        <button class="dropdown-item" type="submit">Xóa bảng PNC</button>
                                    </form>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <form
                                        action="{{ route('workspace.clear') }}"
                                        method="POST"
                                        onsubmit="return confirm('Xóa sạch cả QB và PNC để bắt đầu đợt mới?')"
                                    >
                                        @csrf
                                        <input
                                            type="hidden"
                                            name="target"
                                            value="all"
                                        >
                                        <button class="dropdown-item text-danger fw-semibold" type="submit">Xóa sạch tất
                                            cả (Đợt mới)</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Thanh công cụ xử lý hàng loạt & Export -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="btn-group btn-group-sm" role="group">
                    <button
                        type="button"
                        class="btn"
                        :class="filterMode === 'all' ? 'btn-dark' : '
