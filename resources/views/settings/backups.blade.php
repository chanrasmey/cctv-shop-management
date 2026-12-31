@extends('adminlte::page')

@section('title', 'Backup & Restore')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">
            <i class="fas fa-database mr-2"></i>
            Backup, Restore &amp; Server Status
        </h1>
    </div>
@stop

@section('content')

@if(session('success'))
    <div class="alert alert-success alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        {{ session('error') }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-network-wired mr-1"></i>
            Server, Database &amp; Multi-User Connection Info
        </h3>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <strong>Installation Mode</strong>
                <p class="mb-1">
                    @if($systemInfo['install_mode'] === 'server')
                        <span class="badge badge-success">Server (Multi-User LAN)</span>
                    @elseif($systemInfo['install_mode'] === 'client-db')
                        <span class="badge badge-primary">Client (Remote DB)</span>
                    @else
                        <span class="badge badge-secondary">Standalone / Local</span>
                    @endif
                </p>
            </div>
            <div class="col-md-3">
                <strong>Database Driver</strong>
                <p class="mb-1 text-uppercase">{{ $systemInfo['db_connection'] }}</p>
            </div>
            <div class="col-md-3">
                <strong>Database Target</strong>
                <p class="mb-1">
                    @if($systemInfo['db_connection'] === 'sqlite')
                        {{ basename((string) $systemInfo['db_database']) ?: 'database.sqlite' }}
                    @else
                        {{ $systemInfo['db_host'] }}:{{ $systemInfo['db_port'] ?: '3306' }} / {{ $systemInfo['db_database'] }}
                    @endif
                </p>
            </div>
            <div class="col-md-3">
                <strong>Server Listen Address</strong>
                <p class="mb-1">{{ $systemInfo['bind_host'] }}:{{ $systemInfo['port'] }}</p>
            </div>
        </div>

        @if(! empty($systemInfo['lan_urls']))
            <hr class="my-2">
            <div>
                <strong>Client Connection URL(s) on LAN:</strong>
                @foreach($systemInfo['lan_urls'] as $lanUrl)
                    <code class="ml-2 mr-2">{{ $lanUrl }}</code>
                @endforeach
                <small class="text-muted d-block mt-1">
                    Use any of the URLs above when installing Client PCs or opening the app from another computer on the same network.
                </small>
            </div>
        @endif
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-download mr-1"></i>
                    Create Backup
                </h3>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Generates a portable <code>.zip</code> backup containing all database records and uploaded images (company logo, product images). You can restore this backup onto another computer or when upgrading to a Server MySQL/MariaDB database.
                </p>
                <form action="{{ route('settings.backups.store') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary" {{ $systemInfo['zip_enabled'] ? '' : 'disabled' }}>
                        <i class="fas fa-plus-circle mr-1"></i>
                        Create Backup Now
                    </button>
                    @if(! $systemInfo['zip_enabled'])
                        <small class="text-danger d-block mt-2">
                            PHP ZipArchive extension is not enabled.
                        </small>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card card-warning">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-upload mr-1"></i>
                    Restore from Backup File
                </h3>
            </div>
            <form action="{{ route('settings.backups.restore') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="card-body">
                    <div class="form-group">
                        <label for="backup_file">Select Backup Archive (.zip)</label>
                        <input type="file" name="backup_file" id="backup_file" class="form-control-file" accept=".zip" required>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="confirm_upload_restore" name="confirm_restore" value="1" required>
                        <label class="form-check-label text-danger" for="confirm_upload_restore">
                            I understand this replaces current database data and uploaded files (an automatic safety backup will be created first).
                        </label>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-warning" onclick="return confirm('Restore from this uploaded backup? Current data will be replaced.');">
                        <i class="fas fa-history mr-1"></i>
                        Upload &amp; Restore
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-archive mr-1"></i>
            Saved Server Backups
        </h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-bordered table-hover mb-0">
            <thead>
                <tr>
                    <th>Filename</th>
                    <th>Created</th>
                    <th>Driver</th>
                    <th>Tables / Rows</th>
                    <th>Files</th>
                    <th>Size</th>
                    <th width="240">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($backups as $backup)
                    <tr>
                        <td><code>{{ $backup['filename'] }}</code></td>
                        <td>{{ $backup['modified_at'] }}</td>
                        <td class="text-uppercase">{{ $backup['db_driver'] }}</td>
                        <td>{{ $backup['table_count'] }} tables / {{ number_format($backup['row_count']) }} rows</td>
                        <td>{{ number_format($backup['files_count']) }}</td>
                        <td>{{ number_format($backup['size_bytes'] / 1024, 1) }} KB</td>
                        <td>
                            <a href="{{ route('settings.backups.download', $backup['filename']) }}" class="btn btn-info btn-sm" title="Download">
                                <i class="fas fa-download"></i>
                            </a>

                            <form action="{{ route('settings.backups.restore') }}" method="POST" class="d-inline" onsubmit="return confirm('Restore {{ $backup['filename'] }}? Current data will be replaced (a safety backup is created first).');">
                                @csrf
                                <input type="hidden" name="stored_filename" value="{{ $backup['filename'] }}">
                                <input type="hidden" name="confirm_restore" value="1">
                                <button type="submit" class="btn btn-warning btn-sm" title="Restore">
                                    <i class="fas fa-history"></i> Restore
                                </button>
                            </form>

                            <form action="{{ route('settings.backups.destroy', $backup['filename']) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete backup {{ $backup['filename'] }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            No backups created yet. Click <strong>Create Backup Now</strong> above to create your first backup.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@stop
