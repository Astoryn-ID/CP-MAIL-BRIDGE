@extends('mail-migrations.layout')

@section('title', 'Excel Matching Preview — CPanel Mail Bridge')

@section('content')
<div class="row align-items-center mb-4">
    <div class="col-md-7">
        <h2 class="display-6 mb-1 text-white">Excel Alignment Preview</h2>
        <p class="text-secondary mb-0">Inspect matches, missing targets, extra accounts, and validation errors prior to batch creation.</p>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0 d-flex gap-2 justify-content-md-end">
        <form action="{{ route('mail-migrations.import.confirm') }}" method="POST">
            @csrf
            <input type="hidden" name="import_id" value="{{ $import->id }}">
            <input type="hidden" name="batch_name" value="{{ $hostConfig['batch_name'] }}">
            <input type="hidden" name="old_host" value="{{ $hostConfig['old_host'] }}">
            <input type="hidden" name="old_port" value="{{ $hostConfig['old_port'] }}">
            <input type="hidden" name="old_ssl" value="{{ $hostConfig['old_ssl'] ? 1 : 0 }}">
            <input type="hidden" name="new_host" value="{{ $hostConfig['new_host'] }}">
            <input type="hidden" name="new_port" value="{{ $hostConfig['new_port'] }}">
            <input type="hidden" name="new_ssl" value="{{ $hostConfig['new_ssl'] ? 1 : 0 }}">

            <a href="{{ route('mail-migrations.import.form') }}" class="btn btn-glass-secondary me-2">Cancel</a>
            <button type="submit" class="btn btn-gradient px-4 pulse-active" {{ count($payload['matched']) === 0 ? 'disabled' : '' }}>
                <i class="bi bi-check-circle-fill me-1"></i> Confirm & Create Batch
            </button>
        </form>
    </div>
</div>

<!-- Stats Counter Rows -->
<div class="row g-3 mb-5">
    <div class="col-6 col-md-3">
        <div class="glass-card stat-card success">
            <div class="text-secondary small">Matched Accounts</div>
            <div class="stat-value text-success">{{ count($payload['matched']) }}</div>
            <div class="text-secondary small mt-2">Ready for migration</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="glass-card stat-card warning">
            <div class="text-secondary small">Missing on Target</div>
            <div class="stat-value text-warning">{{ count($payload['missing_target']) }}</div>
            <div class="text-secondary small mt-2">
                @if(count($payload['missing_target']) > 0)
                    <a href="{{ route('mail-migrations.import.download-missing-target', $import->id) }}" class="text-warning text-decoration-none fw-semibold">
                        <i class="bi bi-download"></i> Export CSV
                    </a>
                @else
                    No actions required
                @endif
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="glass-card stat-card info">
            <div class="text-secondary small">Extra on Target</div>
            <div class="stat-value text-info">{{ count($payload['extra_target']) }}</div>
            <div class="text-secondary small mt-2">Will be ignored</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="glass-card stat-card danger">
            <div class="text-secondary small">Invalid Rows</div>
            <div class="stat-value text-danger">{{ count($payload['invalid']) }}</div>
            <div class="text-secondary small mt-2">
                @if(count($payload['invalid']) > 0)
                    <a href="{{ route('mail-migrations.import.download-invalid-rows', $import->id) }}" class="text-danger text-decoration-none fw-semibold">
                        <i class="bi bi-download"></i> Export CSV
                    </a>
                @else
                    Clean file parse
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Server Configuration Details -->
<div class="glass-card mb-5">
    <h5 class="text-white mb-3">Batch Server Configurations</h5>
    <div class="row text-secondary small">
        <div class="col-md-6 mb-2 mb-md-0">
            <span class="fw-semibold text-white">Old Server (Source):</span> 
            <code>{{ $hostConfig['old_host'] }}:{{ $hostConfig['old_port'] }}</code> 
            (SSL: {{ $hostConfig['old_ssl'] ? 'Yes' : 'No' }})
        </div>
        <div class="col-md-6">
            <span class="fw-semibold text-white">New Server (Target):</span> 
            <code>{{ $hostConfig['new_host'] }}:{{ $hostConfig['new_port'] }}</code> 
            (SSL: {{ $hostConfig['new_ssl'] ? 'Yes' : 'No' }})
        </div>
    </div>
</div>

<!-- Preview Lists Tabs -->
<div class="glass-card">
    <ul class="nav nav-tabs nav-tabs-custom mb-4" id="previewTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link nav-link-tab active" id="matched-tab" data-bs-toggle="tab" data-bs-target="#matched-content" type="button" role="tab">
                Matched Mailboxes ({{ count($payload['matched']) }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link nav-link-tab" id="missing-tab" data-bs-toggle="tab" data-bs-target="#missing-content" type="button" role="tab">
                Missing on Target ({{ count($payload['missing_target']) }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link nav-link-tab" id="extra-tab" data-bs-toggle="tab" data-bs-target="#extra-content" type="button" role="tab">
                Extra Target ({{ count($payload['extra_target']) }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link nav-link-tab" id="invalid-tab" data-bs-toggle="tab" data-bs-target="#invalid-content" type="button" role="tab">
                Invalid Rows ({{ count($payload['invalid']) }})
            </button>
        </li>
    </ul>

    <div class="tab-content" id="previewTabsContent">
        <!-- Matched Content -->
        <div class="tab-pane fade show active" id="matched-content" role="tabpanel">
            @if(empty($payload['matched']))
                <div class="text-center py-5 text-secondary">
                    <i class="bi bi-x-circle fs-3 mb-2 d-block"></i>
                    No matched accounts. Ensure both files contain matching email accounts.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Email Account Address</th>
                                <th>Source Password</th>
                                <th>Target Password</th>
                                <th>Quota</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payload['matched'] as $idx => $row)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td class="fw-bold text-white">{{ $row['email'] }}</td>
                                    <td><code class="text-secondary">{{ app(\App\Services\MailAccountExcelImportService::class)->maskPassword($row['source_password'] ?? '') }}</code></td>
                                    <td><code class="text-secondary">{{ app(\App\Services\MailAccountExcelImportService::class)->maskPassword($row['target_password'] ?? '') }}</code></td>
                                    <td>{{ $row['quota'] ?: 'Unlimited' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Missing Content -->
        <div class="tab-pane fade" id="missing-content" role="tabpanel">
            <div class="alert alert-warning bg-warning bg-opacity-10 border-0 text-warning rounded-3 p-4 mb-4 small">
                <div class="d-flex gap-2">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div>
                        <h6 class="alert-heading fw-bold mb-1">Actions Required!</h6>
                        These accounts exist on the source server but are missing from the target. Since this tool does not create accounts on the server, you must create them manually in your new cPanel webmail panel first. Download this CSV list and upload it or use cPanel to batch-create these accounts.
                    </div>
                </div>
            </div>

            @if(empty($payload['missing_target']))
                <div class="text-center py-5 text-secondary">
                    <i class="bi bi-check-circle-fill text-success fs-3 mb-2 d-block"></i>
                    All accounts matched! No missing mailboxes on target server.
                </div>
            @else
                <div class="d-flex justify-content-end mb-3">
                    <a href="{{ route('mail-migrations.import.download-missing-target', $import->id) }}" class="btn btn-glass-secondary btn-sm">
                        <i class="bi bi-download"></i> Download Missing Accounts CSV
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Email Account Address</th>
                                <th>Source Password</th>
                                <th>Quota</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payload['missing_target'] as $idx => $row)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td class="text-white">{{ $row['email'] }}</td>
                                    <td><code class="text-secondary">{{ app(\App\Services\MailAccountExcelImportService::class)->maskPassword($row['source_password'] ?? '') }}</code></td>
                                    <td>{{ $row['quota'] ?: 'Unlimited' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Extra Target Content -->
        <div class="tab-pane fade" id="extra-content" role="tabpanel">
            <div class="alert alert-info bg-info bg-opacity-10 border-0 text-info rounded-3 p-3 mb-4 small">
                <i class="bi bi-info-circle-fill me-1"></i> These accounts exist on the target server but are missing from the source. They will not be affected by the migration.
            </div>

            @if(empty($payload['extra_target']))
                <div class="text-center py-5 text-secondary">
                    No extra accounts found on target server.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Email Account Address</th>
                                <th>Target Password</th>
                                <th>Quota</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payload['extra_target'] as $idx => $row)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td class="text-white">{{ $row['email'] }}</td>
                                    <td><code class="text-secondary">{{ app(\App\Services\MailAccountExcelImportService::class)->maskPassword($row['target_password'] ?? '') }}</code></td>
                                    <td>{{ $row['quota'] ?: 'Unlimited' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Invalid Content -->
        <div class="tab-pane fade" id="invalid-content" role="tabpanel">
            @if(empty($payload['invalid']))
                <div class="text-center py-5 text-secondary">
                    <i class="bi bi-check-circle-fill text-success fs-3 mb-2 d-block"></i>
                    No invalid records found. Excellent!
                </div>
            @else
                <div class="d-flex justify-content-end mb-3">
                    <a href="{{ route('mail-migrations.import.download-invalid-rows', $import->id) }}" class="btn btn-glass-secondary btn-sm">
                        <i class="bi bi-download"></i> Download Invalid Rows CSV
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Row Email Value</th>
                                <th>Password (Raw)</th>
                                <th>Quota</th>
                                <th>Validation Error Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payload['invalid'] as $idx => $row)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td class="text-danger fw-semibold">{{ $row['email'] }}</td>
                                    <td><code>{{ $row['password'] }}</code></td>
                                    <td>{{ $row['quota'] ?: 'N/A' }}</td>
                                    <td><span class="badge bg-danger bg-opacity-15 text-danger border border-danger border-opacity-30 rounded py-1 px-2">{{ $row['reason'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
