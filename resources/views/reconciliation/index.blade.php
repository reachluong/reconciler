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
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="btn-group btn-group-sm" role="group">
                        <button
                            type="button"
                            class="btn"
                            :class="filterMode === 'all' ? 'btn-dark' : 'btn-outline-dark'"
                            @click="filterMode = 'all'"
                        >
                            Tất cả ({{ $pncRows->count() }})
                        </button>
                        <button
                            type="button"
                            class="btn"
                            :class="filterMode === 'pending' ? 'btn-warning' : 'btn-outline-warning'"
                            @click="filterMode = 'pending'"
                        >
                            Pending
                        </button>
                        <button
                            type="button"
                            class="btn"
                            :class="filterMode === 'near' ? 'btn-warning' : 'btn-outline-secondary'"
                            @click="filterMode = 'near'"
                        >
                            <i class="bi bi-exclamation-triangle-fill text-warning"></i> Lệch ±1 ngày
                        </button>
                        <button
                            type="button"
                            class="btn"
                            :class="filterMode === 'approved' ? 'btn-success' : 'btn-outline-success'"
                            @click="filterMode = 'approved'"
                        >
                            Approved
                        </button>
                    </div>

                    {{-- Selectbox 1: Lọc theo Category --}}
                    <select
                        x-model="filterCategory"
                        class="form-select form-select-sm"
                        style="width: auto; min-width: 175px;"
                    >
                        <option value="">-- Tất cả Category --</option>
                        <option value="__uncategorized__">(Chưa có Category)</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>

                    {{-- Selectbox 2: Lọc theo Approve / Chưa Approve --}}
                    <select
                        x-model="filterApproved"
                        class="form-select form-select-sm"
                        style="width: auto; min-width: 155px;"
                    >
                        <option value="">-- Trạng thái duyệt --</option>
                        <option value="1">Đã Approve</option>
                        <option value="0">Chưa Approve</option>
                    </select>

                    {{-- Nút xóa nhanh 2 bộ lọc --}}
                    <button
                        type="button"
                        class="btn btn-outline-secondary btn-sm"
                        x-show="filterCategory !== '' || filterApproved !== ''"
                        @click="filterCategory = ''; filterApproved = ''"
                        title="Xóa lọc Category & Trạng thái"
                    >
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="btn btn-outline-primary btn-sm"
                        @click="runAutoCategorize()"
                        :disabled="busy"
                    >
                        <i class="bi bi-magic me-1"></i> Auto-Categorize
                    </button>
                    <button
                        type="button"
                        class="btn btn-outline-success btn-sm"
                        @click="runApproveClean()"
                        :disabled="busy"
                    >
                        <i class="bi bi-check-all me-1"></i> Approve All Clean
                    </button>
                    <form
                        action="{{ route('export.qb') }}"
                        method="POST"
                        class="d-inline-flex align-items-center gap-2"
                    >
                        @csrf
                        <input
                            type="hidden"
                            name="from_date"
                            value="{{ $from }}"
                        >
                        <input
                            type="hidden"
                            name="to_date"
                            value="{{ $to }}"
                        >
                        <div class="form-check form-check-inline mb-0">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="only_unapproved"
                                value="1"
                                id="onlyUnapprovedCheck"
                            >
                            <label class="form-check-label small" for="onlyUnapprovedCheck">
                                Chỉ xuất chưa Approve
                            </label>
                        </div>
                        <button type="submit" class="btn btn-success btn-sm fw-semibold">
                            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export QuickBooks CSV
                        </button>
                    </form>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 95px;">Nguồn</th>
                            <th style="width: 145px;">Ngày GD</th>
                            <th>Mô tả (Description)</th>
                            <th style="width: 220px;">Category</th>
                            <th class="text-end" style="width: 120px;">Số tiền</th>
                            <th class="text-center" style="width: 155px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pncRows as $row)
                            <tr
                                x-data="{
                                    id: {{ $row->id }},
                                    txn_date: '{{ $row->txn_date->format('Y-m-d') }}',
                                    description: @js($row->description),
                                    category: @js($row->category ?? ''),
                                    status: '{{ $row->status->value }}',
                                    nearDate: @js($row->near_match_date),
                                    saving: false,
                                    async saveField(payload) {
                                        this.saving = true;
                                        try {
                                            const res = await fetch(`/pnc/${this.id}`, {
                                                method: 'PATCH',
                                                headers: {
                                                    'Content-Type': 'application/json',
                                                    'Accept': 'application/json',
                                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                                                },
                                                body: JSON.stringify(payload)
                                            });
                                            const data = await res.json();
                                            if (data.record) {
                                                this.status = data.record.status;
                                                if (this.status === 'excluded') {
                                                    this.$el.remove();
                                                }
                                            }
                                        } finally {
                                            this.saving = false;
                                        }
                                    },
                                    syncWithQb() {
                                        if (!this.nearDate) return;
                                        this.txn_date = this.nearDate;
                                        this.saveField({ txn_date: this.nearDate });
                                    },
                                    toggleApprove() {
                                        const next = this.status === 'approved' ? 'pending' : 'approved';
                                        this.status = next;
                                        this.saveField({ status: next });
                                    },
                                    excludeRow() {
                                        if (!confirm('Ẩn/loại bỏ giao dịch này khỏi danh sách xuất?')) return;
                                        this.saveField({ status: 'excluded' });
                                    },
                                    async saveMerchantRule() {
                                        const keyword = prompt('Nhập từ khóa nhận diện Merchant:', this.description);
                                        if (!keyword) return;
                                        const res = await fetch('{{ route('merchants.store') }}', {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'Accept': 'application/json',
                                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                                            },
                                            body: JSON.stringify({
                                                name: keyword.trim(),
                                                suggested_category: this.category
                                            })
                                        });
                                        if (res.ok) {
                                            alert('Đã lưu vào Merchant Directory!');
                                        } else {
                                            const err = await res.json();
                                            alert(err.message || 'Từ khóa này đã tồn tại trong Merchant Directory.');
                                        }
                                    }
                                }"
                                x-show="
                                    (filterMode === 'all' ||
                                        (filterMode === 'pending' && status === 'pending') ||
                                        (filterMode === 'approved' && status === 'approved') ||
                                        (filterMode === 'near' && nearDate))
&&
                                    (
                                        filterCategory === '' ||
                                        (filterCategory === '__uncategorized__' && category.trim() === '') ||
                                        category === filterCategory
                                    ) &&
                                    (
                                        filterApproved === '' ||
                                        (filterApproved === '1' && status === 'approved') ||
                                        (filterApproved === '0' && status !== 'approved')
                                    )
                                "
                                :class="{
                                    'row-near-match': nearDate && status !== 'approved',
                                    'row-approved': status === 'approved'
                                }"
                            >
                                <td>
                                    @if ($row->account_type === \App\Enums\BankAccountType::Credit)
                                        <span class="badge bg-info text-dark">Credit</span>
                                    @else
                                        <span class="badge bg-secondary">Checking</span>
                                    @endif
                                </td>

                                <td>
                                    <input
                                        type="date"
                                        class="form-control form-control-sm inline-input"
                                        x-model="txn_date"
                                        @change="saveField({ txn_date })"
                                    >
                                    <template x-if="nearDate">
                                        <div class="mt-1">
                                            <button
                                                type="button"
                                                class="btn btn-warning btn-sm py-0 px-1"
                                                style="font-size: 0.72rem;"
                                                @click="syncWithQb()"
                                                title="Đổi ngày khớp với QuickBooks"
                                            >
                                                <i class="bi bi-arrow-repeat"></i> QB: <span x-text="nearDate"></span>
                                            </button>
                                        </div>
                                    </template>
                                </td>

                                <td>
                                    <input
                                        type="text"
                                        class="form-control form-control-sm inline-input"
                                        x-model="description"
                                        @change="saveField({ description })"
                                    >
                                </td>

                                <td>
                                    <div class="input-group input-group-sm">
                                        <input
                                            type="text"
                                            list="category-list"
                                            class="form-control form-control-sm"
                                            placeholder="Chọn / gõ Category..."
                                            x-model="category"
                                            @change="saveField({ category })"
                                        >
                                        <button
                                            type="button"
                                            class="btn btn-outline-secondary"
                                            x-show="category"
                                            @click="saveMerchantRule()"
                                            title="Lưu từ khóa này vào Merchant Directory"
                                        >
                                            <i class="bi bi-bookmark-plus"></i>
                                        </button>
                                    </div>
                                </td>

                                <td class="text-end fw-semibold {{ $row->amount < 0 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($row->amount, 2) }}
                                </td>

                                <td class="text-center">
                                    <button
                                        type="button"
                                        class="btn btn-sm"
                                        :class="status === 'approved' ? 'btn-success' : 'btn-outline-success'"
                                        @click="toggleApprove()"
                                    >
                                        <i class="bi"
                                            :class="status === 'approved' ? 'bi-check-circle-fill' : 'bi-check-lg'"
                                        ></i>
                                        <span x-text="status === 'approved' ? 'Approved' : 'Approve'"></span>
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary btn-sm"
                                        @click="excludeRow()"
                                        title="Loại bỏ dòng này"
                                    >
                                        <i class="bi bi-eye-slash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Chưa có giao dịch PNC nào cần xử lý. Hãy import file CSV từ QuickBooks và PNC ở phía
                                    trên.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <datalist id="category-list">
            @foreach ($categories as $cat)
                <option value="{{ $cat }}">
            @endforeach
        </datalist>
    </div>
@endsection

@push('scripts')
    <script>
        function reconcileApp() {
            return {
                filterMode: 'all',
                filterCategory: '',
                filterApproved: '',
                busy: false,
                async runAutoCategorize() {
                    this.busy = true;
                    try {
                        const res = await fetch('{{ route('pnc.auto-categorize') }}', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                            }
                        });
                        const data = await res.json();
                        alert(`Đã tự động gán Category cho ${data.updated} giao dịch!`);
                        if (data.updated > 0) window.location.reload();
                    } finally {
                        this.busy = false;
                    }
                },
                async runApproveClean() {
                    this.busy = true;
                    try {
                        const res = await fetch('{{ route('pnc.approve-clean') }}', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                            }
                        });
                        const data = await res.json();
                        alert(`Đã duyệt nhanh ${data.approved} giao dịch sạch!`);
                        if (data.approved > 0) window.location.reload();
                    } finally {
                        this.busy = false;
                    }
                }
            }
        }
    </script>
@endpush
