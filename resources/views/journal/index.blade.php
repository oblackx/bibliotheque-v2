@extends('layouts.app')

@section('contenu')
<div class="card shadow-sm">
    <div class="card-body">
        <h1 class="card-title fw-bold">Journal d'activité</h1>
        <p class="text-muted small">Journal append-only (RM17 / SEC-21) : lecture seule, aucune écriture via HTTP.</p>

        <form method="GET" action="{{ route('journal.index') }}" class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label">Utilisateur</label>
                <select name="utilisateur" class="form-select">
                    <option value="">Tous</option>
                    @foreach($utilisateurs as $u)
                        <option value="{{ $u->id }}" {{ old('utilisateur') == $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Action</label>
                <select name="action" class="form-select">
                    <option value="">Toutes</option>
                    @foreach($actions as $a)
                        <option value="{{ $a }}" {{ old('action') == $a ? 'selected' : '' }}>{{ $a }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Du</label>
                <input type="date" name="date_debut" value="{{ old('date_debut') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Au</label>
                <input type="date" name="date_fin" value="{{ old('date_fin') }}" class="form-control">
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-striped align-middle table-sm">
                <thead>
                    <tr>
                        <th>ID</th><th>Utilisateur</th><th>Adhérent</th><th>Action</th>
                        <th>Table cible</th><th>Date</th><th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($journal as $ligne)
                        <tr>
                            <td>{{ $ligne->id }}</td>
                            <td>{{ $ligne->user->name ?? '—' }}</td>
                            <td>{{ $ligne->adherent->numero_adherent ?? '—' }}</td>
                            <td>{{ $ligne->action }}</td>
                            <td class="text-muted small">{{ $ligne->table_cible }}</td>
                            <td>{{ $ligne->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="text-muted small">{{ $ligne->adresse_ip ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">Aucune activité pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $journal->links() }}
    </div>
</div>

@endsection
