@extends('layouts.app')

@section('contenu')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <h1 class="card-title fw-bold">{{ $livre->titre }}</h1>
                <p class="text-muted small">
                    @if($livre->categorie) {{ $livre->categorie->nom }} · @endif
                    {{ optional($livre->auteurs)->first()->prenom ?? '' }} {{ optional($livre->auteurs)->first()->nom ?? '' }}
                </p>
            </div>
        </div>

        <hr>

        <div class="row g-4">
            <div class="col-md-6">
                <table class="table table-borderless table-sm">
                    <tr><th style="width:40%" class="text-muted">ISBN</th><td>{{ $livre->isbn ?? '—' }}</td></tr>
                    <tr><th class="text-muted">Éditeur</th><td>{{ $livre->editeur ?? '—' }}</td></tr>
                    <tr><th class="text-muted">Année</th><td>{{ $livre->annee ?? '—' }}</td></tr>
                    <tr><th class="text-muted">Cote</th><td>{{ $livre->cote ?? '—' }}</td></tr>
                </table>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h6 class="fw-bold">Exemplaires</h6>
                        <p class="text-muted small mb-2">
                            Disponibles : <strong>{{ $livre->exemplaires()->disponibles()->count() }}</strong> ·
                            Empruntés : <strong>{{ $livre->exemplaires()->where('statut','emprunte')->count() }}</strong> ·
                            Réservés : <strong>{{ $livre->exemplaires()->where('statut','reserve')->count() }}</strong>
                        </p>

                        @if(Auth::guard('adherent')->check())
                            @if($reservationExistante)
                                <div class="alert alert-info">
                                    Vous avez déjà une réservation active sur cet ouvrage ({{ $reservationExistante->statut }}).
                                </div>
                            @elseif($exemplaireDisponible)
                                <form method="POST" action="{{ route('catalogue.reserver', $livre) }}">
                                    @csrf
                                    <button class="btn btn-success">Réserver cet exemplaire (mis de côté 48h)</button>
                                </form>
                            @else
                                <button class="btn btn-outline-primary disabled">Aucun exemplaire disponible</button>
                                <br><small class="text-muted">Vous pouvez quand même réserver : vous serez mis en file d'attente.</small>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="btn btn-outline-primary">Connectez-vous pour réserver</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <hr>
        <a href="{{ route('catalogue.index') }}" class="btn btn-outline-secondary">Retour au catalogue</a>
    </div>
</div>

@endsection
