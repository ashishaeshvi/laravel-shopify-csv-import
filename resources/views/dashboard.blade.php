<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopify Import Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            background-color: #0f172a;
            color: #f1f5f9;
        }

        .card {
            background-color: #1e293b;
            border: 1px solid #334155;
            color: #f1f5f9;
        }

        .table {
            color: #f1f5f9;
        }

        .table th {
            background-color: #020617 !important;
            color: #94a3b8 !important;
            border-bottom: 2px solid #334155;
        }

        .table td {
            border-bottom: 1px solid #334155/60;
        }

        .terminal-box {
            background-color: #020617;
            font-family: monospace;
            max-height: 320px;
            overflow-y: auto;
        }

        .nav-pills .nav-link {
            color: #94a3b8;
            font-size: 13px;
        }

        .nav-pills .nav-link.active {
            background-color: #10b981;
            color: white;
            font-weight: bold;
        }

        .page-link {
            background-color: #1e293b;
            border-color: #334155;
            color: #94a3b8;
        }

        .page-item.active .page-link {
            background-color: #10b981;
            border-color: #10b981;
        }
    </style>
</head>

<body>

    <div class="container mt-5 mb-5">

        <div class="p-4 mb-4 rounded-3" style="background: linear-gradient(135deg, #059669 0%, #115e59 100%); shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
            <h2 class="fw-bold mb-1"><i class="bi bi-box-seam-fill me-2"></i>Shopify Import Engine</h2>
            <p class="mb-0 text-light opacity-75 small">Asynchronous GraphQL Core with Comprehensive System Log Stream</p>
        </div>

        <div class="card p-4 mb-4 shadow-sm">
            <h4 class="mb-3 text-secondary-emphasis fw-bold">CSV Shopify Import</h4>

            @if(session('success'))
            <div class="alert alert-success bg-success-subtle text-success border border-success-subtle mb-3">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            </div>
            @endif

            <form method="POST" action="{{ route('upload.csv') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <input type="file" name="csv_file" class="form-control bg-dark text-light border-secondary" required>
                </div>
                <button class="btn btn-primary px-4 fw-semibold upload-btn">
                    <i class="bi bi-cloud-arrow-up-fill me-2"></i>Upload CSV
                </button>
            </form>
        </div>

        <div class="row g-4 mt-2">

            <div class="col-12 col-lg-4">
                <div class="card p-3 h-100 shadow-sm">
                    <h5 class="fw-bold border-bottom border-secondary pb-2 mb-3 d-flex justify-content-between align-items-center">
                        <span>Upload Batches</span>
                        <span class="badge bg-secondary fs-7">Total: {{ $uploads->count() }}</span>
                    </h5>

                    <div class="overflow-y-auto" style="max-height: 400px; padding-right: 4px;">
                        @forelse($uploads as $batch)
                        <div class="p-3 mb-2 rounded bg-black bg-opacity-25 border border-secondary text-sm">
                            <div class="d-flex justify-content-between align-items-center fw-semibold">
                                <span class="text-truncate me-2" style="max-width: 150px;" title="{{ $batch->file_name }}">
                                    {{ $batch->file_name }}
                                </span>

                                @if($batch->status == 'completed')
                                <span class="badge bg-success-subtle text-success border border-success border-opacity-25">Completed</span>
                                @elseif($batch->status == 'completed_with_errors')
                                <span class="badge bg-warning-subtle text-warning border border-warning border-opacity-25">With Errors</span>
                                @elseif($batch->status == 'processing')
                                <span class="badge bg-info-subtle text-info border border-info border-opacity-25 placeholder-glow">Processing</span>
                                @else
                                <span class="badge bg-danger-subtle text-danger border border-danger border-opacity-25">Failed</span>
                                @endif
                            </div>
                            <div class="d-flex justify-content-between text-muted small mt-2 pt-2 border-top border-dark">
                                <span>Records: {{ $batch->products_count }} items</span>
                                <span>{{ $batch->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                        @empty
                        <p class="text-muted italic text-center py-4">No import tasks uploaded yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="card p-3 h-100 shadow-sm">

                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 border-b border-secondary pb-3 mb-3">
                        <h5 class="fw-bold mb-0">Product Synchronization Listing</h5>

                        <div class="nav nav-pills gap-1">
                            <a href="{{ route('dashboard') }}" class="nav-link py-1 px-2.5 rounded border border-secondary {{ !$statusFilter ? 'active' : '' }}">All</a>
                            <a href="{{ route('dashboard', ['status' => 'successful']) }}" class="nav-link py-1 px-2.5 rounded border border-secondary text-success {{ $statusFilter == 'successful' ? 'active' : '' }}">Successful</a>
                            <a href="{{ route('dashboard', ['status' => 'failed']) }}" class="nav-link py-1 px-2.5 rounded border border-secondary text-danger {{ $statusFilter == 'failed' ? 'active' : '' }}">Failed</a>
                            <a href="{{ route('dashboard', ['status' => 'processing']) }}" class="nav-link py-1 px-2.5 rounded border border-secondary text-info {{ $statusFilter == 'processing' ? 'active' : '' }}">Processing</a>
                            <a href="{{ route('dashboard', ['status' => 'pending']) }}" class="nav-link py-1 px-2.5 rounded border border-secondary text-warning {{ $statusFilter == 'pending' ? 'active' : '' }}">Pending</a>
                        </div>
                    </div>

                    <div class="table-responsive rounded">
                        <table class="table table-dark table-hover mb-0 alignment-middle align-middle">
                            <thead>
                                <tr class="text-uppercase font-monospace text-muted" style="font-size: 11px; tracking-spacing: 1px;">
                                    <th class="p-3">Product Context</th>
                                    <th class="p-3">SKU Identifier</th>
                                    <th class="p-3">Shopify GID</th>
                                    <th class="p-3 text-end">Sync Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($products as $product)
                                <tr>
                                    <td class="p-3">
                                        <div class="fw-bold text-light">{{ $product->title ?? 'Unnamed Resource' }}</div>
                                        <div class="text-muted font-monospace" style="font-size: 11px;">{{ $product->handle }}</div>
                                    </td>
                                    <td class="p-3 font-monospace text-light-emphasis small">{{ $product->variant_sku ?? '—' }}</td>
                                    <td class="p-3 font-monospace small">
                                        @if($product->shopify_product_id)
                                        <span class="text-info text-opacity-75 select-all">{{ str_replace('gid://shopify/Product/', '', $product->shopify_product_id) }}</span>
                                        @else
                                        <span class="text-muted italic">Not generated</span>
                                        @endif
                                    </td>
                                    <td class="p-3 text-end">
                                        @if($product->status == 'successful')
                                        <span class="badge bg-success-subtle text-success border border-success border-opacity-25">Successful</span>
                                        @elseif($product->status == 'failed')
                                        <span class="badge bg-danger-subtle text-danger border border-danger border-opacity-25">Failed</span>
                                        <div class="text-danger small mt-1 d-block text-truncate ml-auto" style="max-width: 180px; font-size: 10px;" title="{{ $product->error_message }}">
                                            {{ $product->error_message }}
                                        </div>
                                        @elseif($product->status == 'processing')
                                        <span class="badge bg-info-subtle text-info border border-info border-opacity-25 placeholder-wave">Processing</span>
                                        @else
                                        <span class="badge bg-warning-subtle text-warning border border-warning border-opacity-25">Pending</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="p-4 text-center text-muted italic">No sync metrics found under this filter context.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 d-flex justify-content-center">
                        {{ $products->links('pagination::bootstrap-5') }}
                    </div>

                </div>
            </div>
        </div>

        <div class="card mt-4 shadow-sm overflow-hidden">
            <div class="card-header bg-black bg-opacity-50 py-3 px-4 border-bottom border-secondary d-flex flex-col flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2">
                <h6 class="fw-bold mb-0 text-light font-monospace d-flex align-items-center">
                    <span class="spinner-grow spinner-grow-sm text-danger me-2" role="status"></span>
                    LIVE MASTER APPLICATION LOG STREAM
                </h6>

                <div class="nav nav-pills gap-1" style="font-size: 11px;">
                    <a href="{{ route('dashboard', ['log_type' => '']) }}" class="nav-link py-0.5 px-2 rounded border border-dark {{ !$logTypeFilter ? 'bg-secondary text-white' : 'text-muted' }}">ALL LOGS</a>
                    <a href="{{ route('dashboard', ['log_type' => 'success']) }}" class="nav-link py-0.5 px-2 rounded border border-dark {{ $logTypeFilter == 'success' ? 'bg-success text-white' : 'text-success' }}">SUCCESS</a>
                    <a href="{{ route('dashboard', ['log_type' => 'error']) }}" class="nav-link py-0.5 px-2 rounded border border-dark {{ $logTypeFilter == 'error' ? 'bg-danger text-white' : 'text-danger' }}">ERRORS</a>
                    <a href="{{ route('dashboard', ['log_type' => 'info']) }}" class="nav-link py-0.5 px-2 rounded border border-dark {{ $logTypeFilter == 'info' ? 'bg-info text-white' : 'text-info' }}">INFO</a>
                </div>
            </div>

            <div class="terminal-box p-3">
                @forelse($logs as $log)
                <div class="d-flex align-items-start mb-2 text-light-emphasis" style="font-size: 12px; line-height: 1.5;">
                    <span class="text-secondary me-2 select-none">[{{ $log->created_at->format('H:i:s') }}]</span>

                    @if($log->type == 'error')
                    <span class="badge bg-danger-subtle text-danger border border-danger border-opacity-10 py-0.5 px-1 me-2 font-monospace">[CRIT_ERR]</span>
                    <span class="text-danger text-opacity-75 flex-grow-1">{{ $log->message }}</span>
                    @elseif($log->type == 'success')
                    <span class="badge bg-success-subtle text-success border border-success border-opacity-10 py-0.5 px-1 me-2 font-monospace">[SUCCESS]</span>
                    <span class="text-success text-opacity-75 flex-grow-1">{{ $log->message }}</span>
                    @elseif($log->type == 'warning')
                    <span class="badge bg-warning-subtle text-warning border border-warning border-opacity-10 py-0.5 px-1 me-2 font-monospace">[WARN]</span>
                    <span class="text-warning text-opacity-75 flex-grow-1">{{ $log->message }}</span>
                    @else
                    <span class="badge bg-info-subtle text-info border border-info border-opacity-10 py-0.5 px-1 me-2 font-monospace">[PROCESS]</span>
                    <span class="text-info text-opacity-75 flex-grow-1">{{ $log->message }}</span>
                    @endif
                </div>
                @empty
                <div class="text-muted italic text-center py-5 font-monospace">&gt;_ Code Base Terminal output is quiet. No logs present.</div>
                @endforelse
            </div>

            <div class="card-footer bg-black bg-opacity-20 d-flex justify-content-center py-2">
                {{ $logs->links('pagination::bootstrap-5') }}
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {

            const badges = document.querySelectorAll('.badge');

            const uploadButton = document.querySelector('.upload-btn');
            let backgroundJobRunning = false;
            let backgroundJobRunningFa = false;
            badges.forEach(function(badge) {
                const statusText = badge.textContent.trim().toLowerCase();

                if (statusText.includes('processing') || statusText.includes('pending')) {
                    backgroundJobRunning = true;
                } else if (statusText.includes('failed')) {
                    backgroundJobRunningFa = true;
                }
            });


            if (backgroundJobRunning) {
                if (uploadButton) {
                    uploadButton.disabled = true;
                    uploadButton.style.opacity = "0.5";
                    uploadButton.style.cursor = "not-allowed"; 
                }

                console.log("Shopify Sync is running in background... Redirecting to main dashboard for live updates.");

                setTimeout(function() {
                    window.location.href = "{{ route('dashboard') }}";
                }, 3000);
            }

            if (backgroundJobRunningFa) {

                setTimeout(function() {
                   location.reload();
                }, 500);
            }



        });
    </script>
</body>

</html>