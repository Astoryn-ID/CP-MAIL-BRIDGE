@extends('mail-migrations.layout')

@section('title', 'Create Batch Manual — CPanel Mail Bridge')

@section('content')
<div class="row mb-4">
    <div class="col-md-8">
        <h2 class="display-6 mb-1 text-white">Create Batch (Manual CSV)</h2>
        <p class="text-secondary mb-0">Manually insert a comma-separated list of mailboxes along with target host server details.</p>
    </div>
    <div class="col-md-4 text-md-end mt-2 mt-md-0">
        <a href="{{ route('mail-migrations.index') }}" class="btn btn-glass-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

<form action="{{ route('mail-migrations.store') }}" method="POST">
    @csrf
    
    <div class="row g-4">
        <!-- Configuration Card -->
        <div class="col-lg-5">
            <div class="glass-card h-100">
                <h4 class="text-white mb-4"><i class="bi bi-gear-fill text-indigo me-2"></i>Batch Settings</h4>
                
                <div class="mb-3">
                    <label for="batch_name" class="form-label text-secondary small fw-medium">Batch Name</label>
                    <input type="text" class="form-control form-control-custom" id="batch_name" name="batch_name" placeholder="e.g. Migration Domain.com (Phase 1)" value="{{ old('batch_name') }}" required>
                </div>
                
                <!-- Old Server Configuration -->
                <div class="border-top border-secondary border-opacity-10 pt-4 mt-4">
                    <h5 class="text-white mb-3"><i class="bi bi-server text-secondary me-2"></i>Old Host (Source Server)</h5>
                    <div class="mb-3">
                        <label for="old_host" class="form-label text-secondary small fw-medium">Old Host / IP</label>
                        <input type="text" class="form-control form-control-custom" id="old_host" name="old_host" placeholder="e.g. 192.168.1.1 or old.host.com" value="{{ old('old_host') }}" required>
                        <div class="form-text text-secondary opacity-50 small mt-1">Must use server IP/hostname directly instead of mail.domain.com.</div>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="old_port" class="form-label text-secondary small fw-medium">Port</label>
                            <input type="number" class="form-control form-control-custom" id="old_port" name="old_port" value="{{ old('old_port', 993) }}" required>
                        </div>
                        <div class="col-6 mb-3 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input class="form-check-input form-check-input-custom" type="checkbox" id="old_ssl" name="old_ssl" value="1" {{ old('old_ssl', '1') == '1' ? 'checked' : '' }}>
                                <label class="form-check-label text-secondary small ms-1" for="old_ssl">Use SSL</label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- New Server Configuration -->
                <div class="border-top border-secondary border-opacity-10 pt-4 mt-4">
                    <h5 class="text-white mb-3"><i class="bi bi-server text-indigo me-2"></i>New Host (Target Server)</h5>
                    <div class="mb-3">
                        <label for="new_host" class="form-label text-secondary small fw-medium">New Host / IP</label>
                        <input type="text" class="form-control form-control-custom" id="new_host" name="new_host" placeholder="e.g. 192.168.10.5 or new.host.com" value="{{ old('new_host') }}" required>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="new_port" class="form-label text-secondary small fw-medium">Port</label>
                            <input type="number" class="form-control form-control-custom" id="new_port" name="new_port" value="{{ old('new_port', 993) }}" required>
                        </div>
                        <div class="col-6 mb-3 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input class="form-check-input form-check-input-custom" type="checkbox" id="new_ssl" name="new_ssl" value="1" {{ old('new_ssl', '1') == '1' ? 'checked' : '' }}>
                                <label class="form-check-label text-secondary small ms-1" for="new_ssl">Use SSL</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- CSV Textarea Input -->
        <div class="col-lg-7">
            <div class="glass-card h-100 d-flex flex-column">
                <h4 class="text-white mb-2"><i class="bi bi-file-earmark-text-fill text-indigo me-2"></i>Mailbox CSV Data</h4>
                <p class="text-secondary small mb-4">Provide a list of mailboxes to migrate. Include the header row: <code>email,source_password,target_password</code></p>
                
                <div class="mb-3 flex-grow-1 d-flex flex-column">
                    <label for="csv_data" class="form-label text-secondary small fw-medium">Paste CSV Content</label>
                    <textarea class="form-control form-control-custom flex-grow-1 font-monospace" id="csv_data" name="csv_data" rows="12" placeholder="email,source_password,target_password&#10;admin@domain.com,sourcepass123,targetpass123&#10;info@domain.com,sourcepass456,targetpass456" style="min-height: 250px; font-size: 0.9rem;" required>{{ old('csv_data') }}</textarea>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-secondary border-opacity-10">
                    <div class="text-secondary small">
                        <i class="bi bi-info-circle-fill me-1"></i> Passwords are automatically encrypted at rest.
                    </div>
                    <button type="submit" class="btn btn-gradient px-4">
                        <i class="bi bi-plus-circle-fill me-1"></i> Create & Parse Batch
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
