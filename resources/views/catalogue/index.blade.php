@extends('layouts.app')

@section('contenu')
<div class="card shadow-sm">
    <div class="card-body">
        <h1 class="card-title fw-bold">Catalogue</h1>

        <form method="GET" action="{{ route('catalogue.index') }}" class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label">Recherche</label>
                <input type="search" name="q" value="{{ $search ?? '' }}" placeholder="Titre, auteur, ISBN…" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Catégorie</label>
                <select name="categorie" class="form-select">
                    <option value="">Toutes</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->nom }}">{{ $c->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-primary w-100">Rechercher</button>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <a href="{{ route('catalogue.index') }}" class="btn btn-outline-secondary w-100">Réinitialiser</a>
            </div>
        </form>

        <div class="row g-4">
            @foreach($livres as $livre)
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title">{{ $livre->titre }}</h5>
                            <p class="text-muted small">
                                @if($livre->categorie) {{ $livre->categorie->nom }} · @endif
                                {{ optional($livre->auteurs)->first()->nom ?? 'Auteur inconnu' }}
                            </p>
                            <p class="card-text flex-fill text-secondary small">
                                {{ optional($livre->auteurs)->first()->prenom ?? '' }} {{ optional($livre->auteurs)->first()->nom ?? '' }}
                            </p>
                            @if($exemplaireDisponible = $livre->exemplaires()->disponibles()->first())
                                <span class="badge bg-success mt-auto">Disponible ({{ $livre->exemplaires()->disponibles()->count() }} ex.)</span>
                            @else
                                <span class="badge bg-secondary mt-auto">Indisponible</span>
                            @endif
                            <a href="{{ route('catalogue.show', $livre) }}" class="btn btn-primary mt-2">Voir le détail</a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <p class="text-muted">Aucun livre ne correspond à votre recherche.</p>
                </div>
            @endforeach
        </div>

        {{ $livres->links() }}
    </div>
</div>

@endsection
