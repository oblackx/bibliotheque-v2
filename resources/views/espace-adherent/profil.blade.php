@extends('layouts.app')

@section('contenu')
<div class="card shadow-sm">
    <div class="card-body">
        <h1 class="card-title fw-bold">Mon profil</h1>
        <a href="{{ route('espace.adherent') }}" class="btn btn-outline-secondary btn-sm">Retour</a>

        <div class="row g-4 mt-4">
            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title fw-bold">Informations personnelles</h5>
                        <table class="table table-borderless table-sm">
                            <tr><th style="width:35%" class="text-muted">Nom</th><td>{{ $adherent->nom }}</td></tr>
                            <tr><th class="text-muted">Prénom</th><td>{{ $adherent->prenom }}</td></tr>
                            <tr><th class="text-muted">Email</th><td>{{ $adherent->email }}</td></tr>
                            <tr><th class="text-muted">Numéro adhérent</th><td>{{ $adherent->numero_adherent }}</td></tr>
                            <tr><th class="text-muted">Téléphone</th><td>{{ $adherent->telephone ?? '—' }}</td></tr>
                            <tr><th class="text-muted">Adresse</th><td>{{ $adherent->adresse ?? '—' }}</td></tr>
                            <tr><th class="text-muted">Date d'adhésion</th><td>{{ $adherent->date_adhesion?->format('d/m/Y') ?? '—' }}</td></tr>
                            <tr><th class="text-muted">Statut</th><td>
                                <span class="badge bg-{{ $adherent->estActif() ? 'success' : 'danger' }}">
                                    {{ $adherent->estActif() ? 'Actif' : 'Inactif' }}
                                </span>
                            </td></tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title fw-bold">Protection des données (Loi 09-08)</h5>
                        <p class="text-muted small">
                            Conformément à la loi n° 09-08 relative à la protection des personnes physiques à l'égard du traitement des données à caractère personnel,
                            vos données sont traitées uniquement pour la gestion de votre adhésion et de vos emprunts à la bibliothèque.
                        </p>
                        <ul class="list-unstyled small text-muted">
                            <li>• Vos données ne sont pas communiquées à des tiers.</li>
                            <li>• Vous disposez d'un droit d'accès, de rectification et d'opposition.</li>
                            <li>• Le mot de passe est stocké de façon hachée (jamais en clair).</li>
                            <li>• Consultez <a href="#" class="text-decoration-none">la politique de confidentialité</a> pour plus d'informations.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
