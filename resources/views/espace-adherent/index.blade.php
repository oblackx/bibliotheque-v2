@extends('layouts.app')

@section('contenu')
<div class="card shadow-sm">
    <div class="card-body">
        <h1 class="card-title fw-bold mb-1">Espace adhérent — {{ $adherent->prenom }} {{ $adherent->nom }}</h1>
        <p class="text-muted small mb-3">Numéro : {{ $adherent->numero_adherent }} · {{ $adherent->estActif() ? 'Compte actif' : 'Compte inactif' }}</p>

        <div class="row g-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white h-100">
                    <div class="card-body">
                        <div class="fw-bold fs-4">{{ $empruntsEnCours->count() }}</div>
                        <div class="opacity-75">Emprunts en cours</div>
                        <a href="{{ route('espace.adherent.emprunts') }}" class="stretched-link text-white-opacity-75"></a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white h-100">
                    <div class="card-body">
                        <div class="fw-bold fs-4">{{ $reservationsActives->count() }}</div>
                        <div class="opacity-75">Réservations actives</div>
                        <a href="{{ route('espace.adherent.reservations') }}" class="stretched-link text-white-opacity-75"></a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-{{ $sanctionsActives->count() ? 'danger' : 'success' }} text-white h-100">
                    <div class="card-body">
                        <div class="fw-bold fs-4">{{ $sanctionsActives->count() }}</div>
                        <div class="opacity-75">Sanctions actives</div>
                        <a href="{{ route('espace.adherent.sanctions') }}" class="stretched-link text-white-opacity-75"></a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-secondary text-white h-100">
                    <div class="card-body">
                        <div class="fw-bold fs-4" id="compteurNonLues">{{ $nbNonLues }}</div>
                        <div class="opacity-75">Notifications non lues</div>
                        <a href="{{ route('espace.adherent.notifications') }}" class="stretched-link text-white-opacity-75"></a>
                    </div>
                </div>
            </div>
        </div>

        <hr>

        <div class="row g-4">
            <!-- Emprunts en cours -->
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-light">
                        <h6 class="mb-0 fw-bold">Mes emprunts en cours</h6>
                    </div>
                    <div class="card-body">
                        @if($empruntsEnCours->count())
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr><th>Livre</th><th class="text-end">Retour prévu</th><th class="text-end">Action</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($empruntsEnCours as $e)
                                        <tr>
                                            <td>{{ optional($e->exemplaire->livre)->titre }}</td>
                                            <td class="text-end">{{ $e->date_retour_prevue?->format('d/m/Y') }}</td>
                                            <td class="text-end">
                                                <form method="POST" action="{{ route('espace.adherent.emprunts.prolonger', $e->id) }}" class="d-inline" onsubmit="return confirm('Prolonger cet emprunt ?')">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-primary">Prolonger</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <p class="text-muted small mb-0">Aucun emprunt en cours.</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Réservations actives -->
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-light">
                        <h6 class="mb-0 fw-bold">Mes réservations actives</h6>
                    </div>
                    <div class="card-body">
                        @if($reservationsActives->count())
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr><th>Livre</th><th>Statut</th><th class="text-end">Limite retrait</th><th class="text-end">Action</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($reservationsActives as $r)
                                        <tr>
                                            <td>{{ $r->livre->titre }}</td>
                                            <td><span class="badge bg-{{ $r->statut === 'notifiee' ? 'info' : 'secondary' }}">{{ ucfirst($r->statut) }}</span></td>
                                            <td class="text-end">{{ $r->date_limite_retrait?->format('d/m/Y H:i') }}</td>
                                            <td class="text-end">
                                                <form method="POST" action="{{ route('espace.adherent.reservations.annuler', $r->id) }}" class="d-inline" onsubmit="return confirm('Annuler cette réservation ?')">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-danger">Annuler</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <p class="text-muted small mb-0">Aucune réservation active.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mt-4">
            <!-- Sanctions actives -->
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-light">
                        <h6 class="mb-0 fw-bold">Mes sanctions</h6>
                    </div>
                    <div class="card-body">
                        @if($sanctionsActives->count())
                            <table class="table table-sm align-middle">
                                <thead><tr><th>Type</th><th>Motif</th><th class="text-end">Fin</th></tr></thead>
                                <tbody>
                                    @foreach($sanctionsActives as $s)
                                        <tr>
                                            <td>{{ ucfirst($s->type) }}</td>
                                            <td>{{ $s->motif }}</td>
                                            <td class="text-end">{{ $s->date_fin?->format('d/m/Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <p class="text-muted small mb-0">Aucune sanction active.</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Notifications récentes -->
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold">Notifications récentes</h6>
                        <a href="{{ route('espace.adherent.notifications') }}" class="btn btn-sm btn-outline-secondary">Voir toutes</a>
                    </div>
                    <div class="card-body">
                        @if($notificationsRecentes->count())
                            <ul class="list-unstyled small">
                                @foreach($notificationsRecentes as $n)
                                    <li class="{{ !$n->lue ? 'fw-bold' : 'text-muted' }} mb-2 d-flex justify-content-between align-items-start">
                                        <div>{{ $n->message }}</div>
                                        @if(!$n->lue)
                                            <form method="POST" action="{{ route('espace.adherent.notifications.lue', $n->id) }}" class="d-inline ms-2">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-primary">Lue</button>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-muted small mb-0">Aucune notification.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('js/espace-adherent.js') }}"></script>
@endpush

@endsection
