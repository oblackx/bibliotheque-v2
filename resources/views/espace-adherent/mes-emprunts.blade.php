@extends('layouts.app')

@section('contenu')
<div class="card shadow-sm">
    <div class="card-body">
        <h1 class="card-title fw-bold">Mes emprunts</h1>
        <a href="{{ route('espace.adherent') }}" class="btn btn-outline-secondary btn-sm">Retour</a>

        <div class="table-responsive mt-3">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Livre</th><th>Exemplaire</th><th class="text-center">Emprunté le</th>
                        <th class="text-center">Retour prévu</th><th class="text-center">Retourné le</th>
                        <th class="text-center">Statut</th><th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($emprunts as $e)
                        <tr>
                            <td>{{ optional($e->exemplaire->livre)->titre }}</td>
                            <td>{{ optional($e->exemplaire)->code_barre }}</td>
                            <td class="text-center">{{ $e->date_emprunt?->format('d/m/Y') }}</td>
                            <td class="text-center">{{ $e->date_retour_prevue?->format('d/m/Y') }}</td>
                            <td class="text-center">{{ $e->date_retour_effective?->format('d/m/Y') ?? '-' }}</td>
                            <td class="text-center">
                                <span class="badge bg-{{ $e->statut === 'en_cours' ? 'primary' : ($e->statut === 'rendu' ? 'success' : 'secondary') }}">
                                    {{ ucfirst($e->statut) }}
                                </span>
                            </td>
                            <td class="text-end">
                                @if($e->statut === 'en_cours' && !$e->estEnRetard())
                                    <form method="POST" action="{{ route('espace.adherent.emprunts.prolonger', $e->id) }}" class="d-inline" onsubmit="return confirm('Prolonger cet emprunt ?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-primary">Prolonger</button>
                                    </form>
                                @elseif($e->estEnRetard())
                                    <span class="badge bg-danger text-white text-xs">En retard</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">Aucun emprunt.</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
