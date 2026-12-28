@extends('layouts.app')

@section('contenu')
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h1 class="card-title fw-bold mb-3">Tableau de bord — Bibliothèque</h1>
        <p class="text-muted">Indicateurs et graphiques d'activité (filtres par période et catégorie).</p>

        <form method="GET" action="{{ route('admin.dashboard') }}" class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label">Début</label>
                <input type="date" name="debut" value="{{ $dateDebut->format('Y-m-d') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Fin</label>
                <input type="date" name="fin" value="{{ $dateFin->format('Y-m-d') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Catégorie</label>
                <select name="categorie" class="form-select">
                    <option value="">Toutes</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->nom }}">{{ $cat->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-primary w-100">Filtrer</button>
            </div>
        </form>

        <div class="row g-3">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="fw-bold fs-4">{{ $indicateurs['nb_livres'] }}</div>
                        <div class="opacity-75">Livres</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="fw-bold fs-4">{{ $indicateurs['nb_exemplaires'] }}</div>
                        <div class="opacity-75">Exemplaires</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="fw-bold fs-4">{{ $indicateurs['nb_adherents'] }}</div>
                        <div class="opacity-75">Adhérents</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body">
                        <div class="fw-bold fs-4">{{ $indicateurs['nb_emprunts_en_cours'] }}</div>
                        <div class="opacity-75">Emprunts en cours</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <div class="fw-bold fs-4">{{ $indicateurs['nb_emprunts_en_retard'] }}</div>
                        <div class="opacity-75">Emprunts en retard</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-secondary text-white">
                    <div class="card-body">
                        <div class="fw-bold fs-4">{{ $indicateurs['nb_reservations_en_attente'] }}</div>
                        <div class="opacity-75">Réservations en attente</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-dark text-white">
                    <div class="card-body">
                        <div class="fw-bold fs-4">{{ $indicateurs['nb_sanctions_actives'] }}</div>
                        <div class="opacity-75">Sanctions actives</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Graphique : emprunts par mois -->
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title fw-bold mb-3">Emprunts par mois</h5>
                <canvas id="chartEmpruntsParMois" height="120"></canvas>
            </div>
        </div>
    </div>

    <!-- Graphique : exemplaires par statut -->
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title fw-bold mb-3">Exemplaires par statut</h5>
                <canvas id="chartExemplairesStatut" height="120"></canvas>
            </div>
        </div>
    </div>

    <!-- Graphique : sanctions par type -->
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title fw-bold mb-3">Sanctions par type</h5>
                <canvas id="chartSanctionsType" height="120"></canvas>
            </div>
        </div>
    </div>

    <!-- Top livres -->
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title fw-bold mb-3">Livres les plus empruntés</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Livre</th>
                                <th>Catégorie</th>
                                <th class="text-end">Emprunts</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($topLivres as $livre)
                                <tr>
                                    <td>{{ $livre->titre }}</td>
                                    <td>{{ $livre->categorie_nom ?? '-' }}</td>
                                    <td class="text-end">{{ $livre->emprunts_count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted">Aucun emprunt.</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Export CSV -->
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title fw-bold mb-3">Export</h5>
                <p class="text-muted small mb-3">Export CSV des emprunts (filtrable par date, catégorie, statut).</p>
                <a href="{{ route('admin.statistiques.export-csv') }}?{{ request()->query() }}" class="btn btn-outline-success w-100">
                    <svg class="bi bi-download" width="16" height="16" fill="currentColor"><path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/><path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708z"/></svg>
                    Télécharger CSV
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Graphique : emprunts par mois
    var ctx1 = document.getElementById('chartEmpruntsParMois');
    if (ctx1) {
        new Chart(ctx1, {
            type: 'bar',
            data: {
                labels: {{ $empruntsParMois->pluck('mois')->toJson() | raw }},
                datasets: [{
                    label: 'Emprunts',
                    data: {{ $empruntsParMois->pluck('total')->toJson() | raw }},
                    backgroundColor: 'rgba(54, 162, 235, 0.7)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: { responsive: true, plugins: { title: { display: false } } }
        });
    }

    // Graphique : exemplaires par statut
    var ctx2 = document.getElementById('chartExemplairesStatut');
    if (ctx2) {
        new Chart(ctx2, {
            type: 'pie',
            data: {
                labels: {{ $exemplairesParStatut->pluck('statut')->toJson() | raw }},
                datasets: [{
                    data: {{ $exemplairesParStatut->pluck('total')->toJson() | raw }},
                    backgroundColor: ['#198754', '#ffc107', '#dc3545', '#6c757d']
                }]
            },
            options: { responsive: true, plugins: { title: { display: false } } }
        });
    }

    // Graphique : sanctions par type
    var ctx3 = document.getElementById('chartSanctionsType');
    if (ctx3) {
        new Chart(ctx3, {
            type: 'doughnut',
            data: {
                labels: {{ $sanctionsParType->pluck('type')->toJson() | raw }},
                datasets: [{
                    data: {{ $sanctionsParType->pluck('total')->toJson() | raw }},
                    backgroundColor: ['#ffc107', '#dc3545', '#6c757d']
                }]
            },
            options: { responsive: true, plugins: { title: { display: false } } }
        });
    }
});
</script>
@endsection
