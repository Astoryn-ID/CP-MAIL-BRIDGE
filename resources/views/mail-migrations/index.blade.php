@extends('mail-migrations.layout')

@section('title', 'Dashboard Batches — CPanel Mail Bridge')

@section('content')
<div class="row align-items-center mb-4">
    <div class="col-md-6">
        <h2 class="display-6 mb-1 text-white">Migration Batches</h2>
        <p class="text-secondary mb-0">Monitor and manage all cPanel IMAP mailbox migrations.</p>
    </div>
    <div class="col-md-6 text-md-end mt-3 mt-md-0 d-flex gap-2 justify-content-md-end">
        <a href="{{ route('mail-migrations.create') }}" class="btn btn-glass-secondary">
            <i class="bi bi-plus-circle"></i> Manual CSV
        </a>
        <a href="{{ route('mail-migrations.import.form') }}" class="btn btn-gradient">
            <i class="bi bi-file-earmark-excel"></i> Excel Auto-Match
        </a>
    </div>
</div>

<!-- Batches Table -->
<div class="glass-card">
    @if($batches->isEmpty())
        <div class="text-center py-5">
            <div class="mb-4">
                <i class="bi bi-shuffle text-secondary opacity-30" style="font-size: 4.5rem;"></i>
            </div>
            <h4 class="text-white">No Migration Batches Found</h4>
            <p class="text-secondary max-w-md mx-auto mb-4">Get started by importing accounts manually via a CSV string or upload Excel matching files from your old and new servers.</p>
            <div class="d-flex justify-content-center gap-2">
                <a href="{{ route('mail-migrations.create') }}" class="btn btn-glass-secondary">Manual CSV Text</a>
                <a href="{{ route('mail-migrations.import.form') }}" class="btn btn-gradient">Excel Auto-Match</a>
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Batch Details</th>
                        <th>Source & Target Servers</th>
                        <th>Accounts</th>
                        <th>Overall Messages</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($batches as $batch)
                        <tr>
                            <td>
                                <a href="{{ route('mail-migrations.show', $batch->id) }}" class="text-white text-decoration-none fw-bold hover:text-indigo">
                                    {{ $batch->batch_name }}
                                </a>
                                <div class="text-secondary small mt-1">
                                    Created {{ $batch->created_at->diffForHumans() }}
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2 text-secondary small">
                                    <span class="text-white">{{ $batch->old_host }}</span>
                                    <i class="bi bi-arrow-right-short fs-5 text-indigo"></i>
                                    <span class="text-white">{{ $batch->new_host }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="fw-medium text-white">{{ $batch->accounts_count }}</span> accounts
                            </td>
                            <td style="width: 25%;">
                                @if($batch->total_messages > 0)
                                    <div class="d-flex justify-content-between small text-secondary mb-1">
                                        <span>{{ number_format($batch->migrated_messages) }} / {{ number_format($batch->total_messages) }} Migrated</span>
                                        <span class="fw-semibold">{{ round(($batch->migrated_messages / $batch->total_messages) * 100) }}%</span>
                                    </div>
                                    <div class="progress progress-custom">
                                        <div class="progress-bar progress-bar-custom" role="progressbar" style="width: {{ ($batch->migrated_messages / $batch->total_messages) * 100 }}%"></div>
                                    </div>
                                @else
                                    <span class="text-secondary opacity-50">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge-custom badge-{{ $batch->status }}">
                                    @if($batch->status === 'running')
                                        <span class="spinner-border spinner-border-sm me-1" role="status"></span>
                                    @elseif($batch->status === 'completed')
                                        <i class="bi bi-check2 me-1"></i>
                                    @elseif($batch->status === 'failed')
                                        <i class="bi bi-x-circle me-1"></i>
                                    @endif
                                    {{ $batch->status }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('mail-migrations.show', $batch->id) }}" class="btn-action-icon" title="View details">
                                    <i class="bi bi-eye-fill"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
        <!-- Pagination Links -->
        <div class="d-flex justify-content-center">
            {{ $batches->links() }}
        </div>
    @endif
</div>
@endsection
