@extends('mail-migrations.layout')

@section('title', 'Batch Details — CPanel Mail Bridge')

@section('content')
<div class="row align-items-center mb-4">
    <div class="col-md-6">
        <div class="d-flex align-items-center gap-2 mb-2">
            <a href="{{ route('mail-migrations.index') }}" class="btn btn-action-icon text-secondary" style="width: 32px; height: 32px;">
                <i class="bi bi-chevron-left"></i>
            </a>
            <span class="text-secondary small">Back to Batches</span>
        </div>
        <h2 class="display-6 mb-1 text-white">{{ $batch->batch_name }}</h2>
        <div class="d-flex align-items-center gap-2 text-secondary small">
            <span>{{ $batch->old_host }}</span>
            <i class="bi bi-arrow-right text-indigo"></i>
            <span>{{ $batch->new_host }}</span>
        </div>
    </div>
    <div class="col-md-6 text-md-end mt-3 mt-md-0 d-flex gap-2 justify-content-md-end">
        <!-- Test Batch Connection -->
        <form action="{{ route('mail-migrations.test', $batch->id) }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-glass-secondary">
                <i class="bi bi-patch-check"></i> Test All Connections
            </button>
        </form>

        <!-- Start Batch Migration -->
        <form action="{{ route('mail-migrations.start', $batch->id) }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-gradient px-4 {{ $batch->status === 'running' ? 'disabled' : '' }}">
                <i class="bi bi-play-circle-fill"></i> Run Migration Batch
            </button>
        </form>
    </div>
</div>

<!-- Progress Dashboard Card -->
<div class="glass-card mb-5">
    <div class="row align-items-center mb-4">
        <div class="col-md-6">
            <h5 class="text-white mb-1">Batch Progress Statistics</h5>
            <span class="text-secondary small">Overall copy rate metrics.</span>
        </div>
        <div class="col-md-6 text-md-end mt-2 mt-md-0">
            <span class="badge-custom badge-{{ $batch->status }}">
                @if($batch->status === 'running')
                    <span class="spinner-border spinner-border-sm me-1" role="status"></span>
                @elseif($batch->status === 'completed')
                    <i class="bi bi-check2 me-1"></i>
                @elseif($batch->status === 'failed')
                    <i class="bi bi-x-circle me-1"></i>
                @endif
                Batch {{ $batch->status }}
            </span>
        </div>
    </div>

    <!-- Counters Row -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="p-3 rounded-3 border border-secondary border-opacity-10 text-center" style="background: rgba(255, 255, 255, 0.05);">
                <div class="text-secondary small">Total Accounts</div>
                <div class="h3 mb-0 text-white mt-1 fw-bold">{{ $batch->total_accounts }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="p-3 rounded-3 border border-secondary border-opacity-10 text-center" style="background: rgba(255, 255, 255, 0.05);">
                <div class="text-secondary small">Completed Accounts</div>
                <div class="h3 mb-0 text-success mt-1 fw-bold">{{ $batch->completed_accounts }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="p-3 rounded-3 border border-secondary border-opacity-10 text-center" style="background: rgba(255, 255, 255, 0.05);">
                <div class="text-secondary small">Failed Accounts</div>
                <div class="h3 mb-0 text-danger mt-1 fw-bold">{{ $batch->failed_accounts }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="p-3 rounded-3 border border-secondary border-opacity-10 text-center" style="background: rgba(255, 255, 255, 0.05);">
                <div class="text-secondary small">Messages Migrated</div>
                <div class="h3 mb-0 text-indigo mt-1 fw-bold">{{ number_format($batch->migrated_messages) }}</div>
            </div>
        </div>
    </div>

    <!-- Progress Meter -->
    @if($batch->total_messages > 0)
        <div class="d-flex justify-content-between small text-secondary mb-2">
            <span>{{ number_format($batch->migrated_messages) }} / {{ number_format($batch->total_messages) }} message files successfully copied</span>
            <span class="fw-semibold">{{ round(($batch->migrated_messages / $batch->total_messages) * 100) }}%</span>
        </div>
        <div class="progress progress-custom mb-2">
            <div class="progress-bar progress-bar-custom {{ $batch->status === 'running' ? 'progress-bar-striped progress-bar-animated' : '' }}" role="progressbar" style="width: {{ ($batch->migrated_messages / $batch->total_messages) * 100 }}%"></div>
        </div>
        <div class="text-secondary small d-flex gap-3 mt-2 opacity-50">
            @if($batch->failed_messages > 0)
                <span class="text-danger"><i class="bi bi-x-circle-fill me-1"></i>{{ number_format($batch->failed_messages) }} failed</span>
            @endif
            <span>Started: {{ $batch->started_at ? $batch->started_at->format('Y-m-d H:i:s') : 'Not started' }}</span>
            @if($batch->finished_at)
                <span>Finished: {{ $batch->finished_at->format('Y-m-d H:i:s') }}</span>
            @endif
        </div>
    @else
        <div class="text-center py-2 text-secondary small">
            <i class="bi bi-info-circle me-1"></i> Progress bar will render once the folders are scanned and message counts are generated.
        </div>
    @endif
</div>

<!-- Accounts List -->
<div class="glass-card">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h5 class="text-white mb-0">Mailboxes In This Batch</h5>
        @if($batch->status === 'running')
            <a href="{{ route('mail-migrations.show', $batch->id) }}" class="btn btn-glass-secondary btn-sm">
                <i class="bi bi-arrow-clockwise"></i> Refresh Progress
            </a>
        @endif
    </div>

    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead>
                <tr>
                    <th>Email Address</th>
                    <th>Status</th>
                    <th>Messages Copy Rate</th>
                    <th>Last Error</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($accounts as $account)
                    <tr>
                        <td>
                            <a href="{{ route('mail-migrations.accounts.show', $account->id) }}" class="text-white fw-bold text-decoration-none">
                                {{ $account->email }}
                            </a>
                            @if($account->started_at)
                                <div class="text-secondary small mt-1" style="font-size: 0.75rem;">
                                    Run {{ $account->started_at->diffForHumans() }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge-custom badge-{{ $account->status }}">
                                @if($account->status === 'running')
                                    <span class="spinner-border spinner-border-sm me-1" role="status"></span>
                                @endif
                                {{ $account->status }}
                            </span>
                        </td>
                        <td style="width: 25%;">
                            @if($account->total_messages > 0 || $account->migrated_messages > 0)
                                <div class="d-flex justify-content-between small text-secondary mb-1" style="font-size: 0.8rem;">
                                    <span>{{ number_format($account->migrated_messages) }} / {{ number_format($account->total_messages) }}</span>
                                    <span class="fw-semibold">{{ $account->total_messages > 0 ? round((($account->migrated_messages + $account->skipped_messages) / $account->total_messages) * 100) : 0 }}%</span>
                                </div>
                                <div class="progress progress-custom" style="height: 6px;">
                                    <div class="progress-bar progress-bar-custom" role="progressbar" style="width: {{ $account->total_messages > 0 ? (($account->migrated_messages + $account->skipped_messages) / $account->total_messages) * 100 : 0 }}%"></div>
                                </div>
                                <div class="text-secondary small mt-1 opacity-50" style="font-size: 0.7rem;">
                                    {{ $account->skipped_messages }} skipped, {{ $account->failed_messages }} failed
                                </div>
                            @else
                                <span class="text-secondary opacity-40">Pending scan</span>
                            @endif
                        </td>
                        <td style="max-width: 200px;">
                            @if($account->last_error)
                                <span class="text-danger small text-truncate d-block" title="{{ $account->last_error }}">
                                    {{ Str::limit($account->last_error, 60) }}
                                </span>
                            @else
                                <span class="text-secondary opacity-50">—</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-2">
                                <!-- Test Single Account -->
                                <form action="{{ route('mail-migrations.accounts.test', $account->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn-action-icon" title="Test Connection">
                                        <i class="bi bi-patch-check-fill"></i>
                                    </button>
                                </form>

                                <!-- Start Single Account -->
                                <form action="{{ route('mail-migrations.accounts.start', $account->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn-action-icon {{ $account->status === 'running' ? 'disabled' : '' }}" title="Run Account Migration">
                                        <i class="bi bi-play-fill text-success"></i>
                                    </button>
                                </form>

                                <!-- View Single Account Detail -->
                                <a href="{{ route('mail-migrations.accounts.show', $account->id) }}" class="btn-action-icon" title="View Logs">
                                    <i class="bi bi-card-list"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Pagination Links -->
    <div class="d-flex justify-content-center">
        {{ $accounts->links() }}
    </div>
</div>
@endsection
