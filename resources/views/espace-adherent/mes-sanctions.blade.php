@extends('layouts.app')

@section('contenu')
<div class="card shadow-sm">
    <div class="card-body">
        <h1 class="card-title fw-bold">Mes sanctions</h1>
        <a href="{{ route('espace.adherent') }}" class="btn btn-outline-secondary btn-sm">Retour</a>

        <div class="table-responsive mt-3">
            <table class="table table-striped align-middle">
                <thead>
                    <tr><th>Type</th><th>Motif</th><th class="text-center">Début</th><th class="text-center">Fin</th><th class="text-center">État</th></tr>
                </thead>
                <tbody>
                    @foreach($sanctions as $s)
                        <tr>
                            <td>{{ ucfirst($s->type) }}</td>
                            <td>{{ $s->motif }}</td>
                            <td class="text-center">{{ $s->date_debut?->format('d/m/Y') }}</td>
                            <td class="text-center">{{ $s->date_fin?->format('d/m/Y') ?? '—' }}</td>
                            <td class="text-center">
                                <span class="badge bg-{{ $s->levee ? 'success' : 'danger' }}">
                                    {{ $s->levee ? 'Levée' : 'Active' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Aucune sanction.</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
