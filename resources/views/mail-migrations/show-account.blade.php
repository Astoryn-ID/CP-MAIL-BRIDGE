@extends('mail-migrations.layout')

@section('title', 'Mailbox Details — CPanel Mail Bridge')

@section('content')
<div class="row align-items-center mb-4">
    <div class="col-md-7">
        <div class="d-flex align-items-center gap-2 mb-2">
            <a href="{{ route('mail-migrations.show', $batch->id) }}" class="btn btn-action-icon text-secondary" style="width: 32px; height: 32px;">
                <i class="bi bi-chevron-left"></i>
            </a>
            <span class="text-secondary small">Back to Batch: {{ $batch->batch_name }}</span>
        </div>
        <h2 class="display-6 mb-1 text-white">{{ $account->email }}</h2>
        <p class="text-secondary mb-0">Review migration transactions and logs for this mailbox.</p>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0 d-flex gap-2 justify-content-md-end">
        <!-- Test Connection -->
        <form action="{{ route('mail-migrations.accounts.test', $account->id) }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-glass-secondary">
                <i class="bi bi-patch-check"></i> Test Connection
            </button>
        </form>

        <!-- Start Migration -->
        <form action="{{ route('mail-migrations.accounts.start', $account->id) }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-gradient px-4 {{ $account->status === 'running' ? 'disabled' : '' }}">
                <i class="bi bi-play-circle-fill"></i> Migrate Now
            </button>
        </form>
    </div>
</div>

<!-- Account Stats & Status -->
<div class="row g-4 mb-5">
    <div class="col-lg-4">
        <div class="glass-card h-100 d-flex flex-column justify-content-between">
            <div>
                <h5 class="text-white mb-3">Mailbox Status</h5>
                <div class="mb-4">
                    <span class="badge-custom badge-{{ $account->status }} fs-6 py-2 px-3">
                        @if($account->status === 'running')
                            <span class="spinner-border spinner-border-sm me-1" role="status"></span>
                        @endif
                        {{ $account->status }}
                    </span>
                </div>
                
                @if($account->last_error)
                    <div class="p-3 bg-danger bg-opacity-10 border border-danger border-opacity-20 rounded-3 text-danger small mb-3">
                        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle-fill"></i> Last Failure Detail:</div>
                        {{ $account->last_error }}
                    </div>
                @endif
            </div>

            <div class="text-secondary small opacity-50 border-top border-secondary border-opacity-10 pt-3">
                <div>Started: {{ $account->started_at ? $account->started_at->format('Y-m-d H:i:s') : 'Never' }}</div>
                <div>Finished: {{ $account->finished_at ? $account->finished_at->format('Y-m-d H:i:s') : 'Never' }}</div>
            </div>
        </div>
    </div>

    <!-- Message Counters -->
    <div class="col-lg-8">
        <div class="glass-card h-100">
            <h5 class="text-white mb-4">Message Transfer Progress</h5>
            
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border border-secondary border-opacity-10 text-center" style="background: rgba(255, 255, 255, 0.05);">
                        <div class="text-secondary small">Total Scanned</div>
                        <div class="h3 mb-0 text-white mt-1 fw-bold">{{ number_format($account->total_messages) }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border border-secondary border-opacity-10 text-center" style="background: rgba(255, 255, 255, 0.05);">
                        <div class="text-secondary small">Copied</div>
                        <div class="h3 mb-0 text-success mt-1 fw-bold">{{ number_format($account->migrated_messages) }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border border-secondary border-opacity-10 text-center" style="background: rgba(255, 255, 255, 0.05);">
                        <div class="text-secondary small">Skipped (Duplicate)</div>
                        <div class="h3 mb-0 text-secondary mt-1 fw-bold">{{ number_format($account->skipped_messages) }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 border border-secondary border-opacity-10 text-center" style="background: rgba(255, 255, 255, 0.05);">
                        <div class="text-secondary small">Failed</div>
                        <div class="h3 mb-0 text-danger mt-1 fw-bold">{{ number_format($account->failed_messages) }}</div>
                    </div>
                </div>
            </div>

            <!-- Progress Meter -->
            @if($account->total_messages > 0)
                <div class="d-flex justify-content-between small text-secondary mb-2">
                    <span>Overall Completion Rate</span>
                    <span class="fw-semibold">{{ round((($account->migrated_messages + $account->skipped_messages) / $account->total_messages) * 100) }}%</span>
                </div>
                <div class="progress progress-custom">
                    <div class="progress-bar progress-bar-custom {{ $account->status === 'running' ? 'progress-bar-striped progress-bar-animated' : '' }}" role="progressbar" style="width: {{ (($account->migrated_messages + $account->skipped_messages) / $account->total_messages) * 100 }}%"></div>
                </div>
            @else
                <div class="text-center py-2 text-secondary small opacity-50">
                    No progress data compiled.
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Logs Section -->
<div class="glass-card">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
        <h5 class="text-white mb-0">Message Logs</h5>
        
        <!-- Status Filter Buttons -->
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('mail-migrations.accounts.show', $account->id) }}" class="btn btn-sm {{ !$statusFilter ? 'btn-gradient' : 'btn-glass-secondary' }}">
                All
            </a>
            <a href="{{ route('mail-migrations.accounts.show', [$account->id, 'status' => 'success']) }}" class="btn btn-sm {{ $statusFilter === 'success' ? 'btn-gradient' : 'btn-glass-secondary' }}">
                Success
            </a>
            <a href="{{ route('mail-migrations.accounts.show', [$account->id, 'status' => 'failed']) }}" class="btn btn-sm {{ $statusFilter === 'failed' ? 'btn-gradient' : 'btn-glass-secondary' }}">
                Failed
            </a>
            <a href="{{ route('mail-migrations.accounts.show', [$account->id, 'status' => 'skipped']) }}" class="btn btn-sm {{ $statusFilter === 'skipped' ? 'btn-gradient' : 'btn-glass-secondary' }}">
                Skipped
            </a>
        </div>
    </div>

    @if($logs->isEmpty())
        <div class="text-center py-5 text-secondary">
            <i class="bi bi-card-text fs-3 mb-2 d-block"></i>
            No logs found for the selected status.
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Folder</th>
                        <th>UID</th>
                        <th>Message ID</th>
                        <th>Status</th>
                        <th>Timestamp</th>
                        <th>Details / Error</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        <tr>
                            <td><i class="bi bi-folder-fill text-indigo me-1"></i> {{ $log->folder }}</td>
                            <td><code>{{ $log->source_uid }}</code></td>
                            <td class="font-monospace small" style="max-width: 180px;" title="{{ $log->message_id }}">
                                {{ Str::limit($log->message_id, 30) }}
                            </td>
                            <td>
                                <span class="badge-custom badge-{{ $log->status }}">
                                    {{ $log->status }}
                                </span>
                            </td>
                            <td class="small text-secondary">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                            <td class="small text-danger" style="max-width: 250px;">
                                @if($log->error_message)
                                    <span title="{{ $log->error_message }}">{{ Str::limit($log->error_message, 80) }}</span>
                                @else
                                    <span class="text-secondary opacity-50">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Pagination Links -->
        <div class="d-flex justify-content-center">
            {{ $logs->appends(request()->query())->links() }}
        </div>
    @endif
</div>
@endsection
