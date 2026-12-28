@extends('layouts.app')

@section('contenu')
<div class="card shadow-sm">
    <div class="card-body">
        <h1 class="card-title fw-bold">Mes réservations</h1>
        <a href="{{ route('espace.adherent') }}" class="btn btn-outline-secondary btn-sm">Retour</a>

        <div class="table-responsive mt-3">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Livre</th><th>Statut</th><th class="text-center">Réservé le</th>
                        <th class="text-center">Limite retrait</th><th class="text-center">Exemplaire</th><th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reservations as $r)
                        <tr>
                            <td>{{ $r->livre->titre }}</td>
                            <td><span class="badge bg-{{ $r->statut === 'notifiee' ? 'info' : ($r->statut === 'en_attente' ? 'secondary' : 'danger') }}">{{ ucfirst($r->statut) }}</span></td>
                            <td class="text-center">{{ $r->date_reservation?->format('d/m/Y') }}</td>
                            <td class="text-center">{{ $r->date_limite_retrait?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="text-center">{{ optional($r->exemplaire)->code_barre ?? '-' }}</td>
                            <td class="text-end">
                                @if(in_array($r->statut, ['en_attente', 'notifiee']))
                                    <form method="POST" action="{{ route('espace.adherent.reservations.annuler', $r->id) }}" class="d-inline" onsubmit="return confirm('Annuler cette réservation ?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger">Annuler</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">Aucune réservation.</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
